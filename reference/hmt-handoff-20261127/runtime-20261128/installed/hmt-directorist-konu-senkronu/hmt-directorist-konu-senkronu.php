<?php
/**
 * Plugin Name: HMT Directorist Konu Rehberi Köprüsü
 * Description: Zonguldak'ın mevcut HTML/CSS işletme kartlarını yalnızca yayımlanmış Directorist kayıtlarından besler. Bannerlara, Tatil Planlayıcıya ve core dosyalarına dokunmaz.
 * Version: 1.3.2
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

final class HMT_Directorist_Topic_Bridge_100 {
    const TOPICS = array(
        'restaurants' => array('cat'=>'restoranlar'),
        'accommodation' => array('cat'=>'konaklama'),
        'medical' => array('cat'=>'medikal'),
        'pharmacies' => array('cat'=>'eczaneler'),
        'private_clinics' => array('cat'=>'ozel-klinikler'),
        'dentistry' => array('cat'=>'dis-sagligi'),
        'psychology' => array('cat'=>'psikoloji'),
        'opticians' => array('cat'=>'optikler'),
        'hearing_aids' => array('cat'=>'isitme-cihazlari'),
        'transport' => array('cat'=>'ulasim'),
        'shopping' => array('cat'=>'alisveris'),
        'economy' => array('cat'=>'ekonomi-ve-osb'),
    );

    public static function boot() {
        // HMT's virtual topic route is rendered during the_content priority 8.
        add_filter('the_content', array(__CLASS__, 'replace_topic_cards'), 9999);
        add_filter('template_include', array(__CLASS__, 'special_listing_template'), 9999);
        add_action('template_redirect', array(__CLASS__, 'redirect_basic_listing'), 9);
        add_shortcode('hmt_zonguldak_isletme_rehberi', array(__CLASS__, 'render_all_businesses'));
    }
    private static function test_installation() {
        return trim((string)wp_parse_url(home_url('/'), PHP_URL_PATH), '/') === 'hmt-test';
    }
    private static function allowed_context($content) {
        if (!self::test_installation() || is_admin() || !is_singular('page')) { return false; }
        if (!is_string($content) || strpos($content, 'hmtfood__list') === false || strpos($content, 'hmtfood__grid') === false) { return false; }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return false; }
        $id = (int)get_queried_object_id();
        if (!$id || get_post_field('post_name', $id) !== 'zonguldak') { return false; }
        return true;
    }
    // Use the requested Turkish province route, not any nested lang="en" tag in
    // the fully assembled HMT page. English language snippets can occur inside
    // banners and previously made 12 topic guides render TR visitors in English.
    private static function turkish_zonguldak_route() {
        $path = (string)wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return strpos($path, '/sehirler/zonguldak') !== false
            && strpos($path, '/en/') === false;
    }

    // Text-only adjustments in the existing Zonguldak business guides. Keep
    // HTML structure, image paths, classes, banner positions and card order intact.
    private static function turkish_card_labels($html) {
        if (!self::turkish_zonguldak_route()) { return $html; }
        $labels = array(
            '>HELLO MY RECOMMENDS<' => '>HELLO MY ÖNERİYOR<',
            '>SPONSORED PROMOTION<' => '>SPONSORLU TANITIM<',
            '>MONTHLY PLAN BENEFITS<' => '>AYLIK ÜYELİK AVANTAJLARI<',
            '>MONTHLY SPONSORED PROMOTION<' => '>AYLIK SPONSORLU TANITIM<',
            '>PROMOTION SPACE<' => '>TANITIM ALANI<',
            '>BASIC DIRECTORY ENTRY<' => '>TEMEL REHBER KAYDI<',
            '>FREE DIRECTORY LISTING<' => '>ÜCRETSİZ REHBER KAYDI<',
            '>FEATURED PROFILE<' => '>ÖNE ÇIKAN PROFİL<',
            '>Business details<' => '>İşletme Detayı<',
            '>Call<' => '>Ara<',
            '>Open map<' => '>Haritada Gör<',
            '>Directions<' => '>Yol Tarifi<',
            '>Visit website<' => '>Web Sitesi<',
            '>Request business ownership<' => '>İşletmeni Sahiplen<',
            'İşletmemi Sahiplen' => 'İşletmeni Sahiplen',
            'İşletmemi sahiplen' => 'İşletmeni Sahiplen',
            '>Advertisement<' => '>Reklam<',
            'alt="Category illustration, not a photo of the business"' => 'alt="Temsili kategori görseli; işletmenin gerçek fotoğrafı değildir"',
            'alt="Representative category artwork"' => 'alt="Temsili kategori görseli"',
        );
        $html = strtr($html, $labels);
        $categories = array(
            'Accommodation' => 'Konaklama',
            'Restaurants' => 'Restoranlar',
            'Restaurant' => 'Restoran',
            'Medical' => 'Medikal',
            'Pharmacies' => 'Eczaneler',
            'Pharmacy' => 'Eczane',
            'Private Clinics' => 'Özel Klinikler',
            'Dentistry' => 'Diş Sağlığı',
            'Psychology' => 'Psikoloji',
            'Opticians' => 'Optikler',
            'Hearing Aids' => 'İşitme Cihazları',
            'Transport' => 'Ulaşım',
            'Shopping' => 'Alışveriş',
            'Economy' => 'Ekonomi & OSB',
        );
        $html = preg_replace_callback(
            '~(<p\\b[^>]*class="[^"]*\\bhmtfood__(?:meta|showcase-meta)\\b[^"]*"[^>]*>)(.*?)(</p>)~s',
            static function ($m) use ($categories) {
                return $m[1] . strtr($m[2], $categories) . $m[3];
            },
            $html
        );
        return is_string($html) ? $html : '';
    }

    private static function is_private_preview() {
        return isset($_GET['hmt_dir_preview']) && (string)$_GET['hmt_dir_preview'] === '1' && current_user_can('manage_options');
    }
    private static function catalog_source_language($city,$topic,$preview) {
        if ($city !== 'zonguldak' || !in_array($topic, array('restaurants', 'hearing_aids'), true) || $preview || !self::test_installation()
            || rtrim((string)get_option('home'), '/') !== 'https://hellomyturkiye.com/hmt-test'
            || rtrim((string)get_option('siteurl'), '/') !== 'https://hellomyturkiye.com/hmt-test'
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')
            || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
            || wp_unslash($_GET['hmt_konu']) !== $topic) { return ''; }
        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $id = (int)get_queried_object_id();
        if ($path !== '/hmt-test/en/cities/zonguldak/' || $id !== 6985
            || pll_get_post_language($id, 'slug') !== 'en' || (int)pll_get_post($id, 'tr') !== 6984
            || (int)pll_get_post(6984, 'en') !== $id) { return ''; }
        // The hearing-aids pilot is public EN only. Do not extend the restaurant preview policy.
        if ($topic === 'hearing_aids' && (is_admin() || is_preview() || is_feed() || is_embed()
            || !is_singular('page') || !is_main_query() || isset($_GET['hmt_dir_preview'])
            || pll_get_post_language(6984, 'slug') !== 'tr')) { return ''; }
        // Both guides refer to the same physical businesses in the published source catalogue.
        // The renderer still receives EN for labels and links. Only this query uses the source language.
        return 'tr';
    }
    private static function directorist_posts($city,$topic,$preview=false) {
        if (!isset(self::TOPICS[$topic])) { return array(); }
        $source_language = self::catalog_source_language($city,$topic,$preview);
        $term = static function ($slug,$taxonomy) use ($source_language) {
            if ($source_language === '') {
                return get_term_by('slug',$slug,$taxonomy);
            }
            // Resolve term identities in the same verified source language as the posts.
            // The current EN language can otherwise hide both source taxonomies.
            $matches = get_terms(array(
                'taxonomy'=>$taxonomy,'slug'=>$slug,'lang'=>$source_language,
                'hide_empty'=>false,'number'=>2,
            ));
            return is_array($matches) && count($matches)===1 && $matches[0] instanceof WP_Term
                ? $matches[0] : false;
        };
        $root = $term($city,'at_biz_dir-location');
        $cat = $term(self::TOPICS[$topic]['cat'],'at_biz_dir-category');
        if (!$root || is_wp_error($root) || !$cat || is_wp_error($cat)) { return array(); }
        $query = array(
            'post_type'=>'at_biz_dir',
            'post_status'=>$preview ? array('publish','draft') : 'publish',
            'posts_per_page'=>250,
            'orderby'=>'title','order'=>'ASC',
            'no_found_rows'=>true,
            'suppress_filters'=>false,
            'tax_query'=>array('relation'=>'AND',
                array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true),
                array('taxonomy'=>'at_biz_dir-category','field'=>'term_id','terms'=>array((int)$cat->term_id),'include_children'=>false),
            )
        );
        if ($source_language !== '') { $query['lang'] = $source_language; }
        $posts = get_posts($query);
        return is_array($posts) ? $posts : array();
    }
    private static function legacy_number($p) {
        return preg_match('/^hmt-zng-([0-9]{3})-/', (string)$p->post_name, $m) ? (int)$m[1] : 999999;
    }
    private static function district($id, $city) {
        $terms = wp_get_post_terms((int)$id, 'at_biz_dir-location');
        if (!is_array($terms) || is_wp_error($terms)) { return ''; }
        foreach ($terms as $t) {
            if ($t->slug === $city || $t->slug === $city.'-en') { continue; }
            if ((int)$t->parent > 0) { return $t->name === 'Karadeniz Ereğli' ? 'Ereğli' : (string)$t->name; }
        }
        return '';
    }
    private static function paragraph($html,$prefix) {
        if (preg_match('~<p[^>]*>\s*'.preg_quote($prefix,'~').'\s*(.*?)</p>~is', (string)$html, $m)) {
            return trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }
        return '';
    }
    private static function category_text($html, $topic) {
        if (preg_match('~<strong[^>]*>.*?</strong>\s*[—\-]\s*([^<]+)~us', (string)$html, $m)) {
            return trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }
        return ucwords(str_replace('_',' ',$topic));
    }
    private static function record($p,$topic,$city) {
        $n=self::legacy_number($p);
        $id=$n < 999999 ? 'ZNG-'.str_pad((string)$n, 3, '0', STR_PAD_LEFT) : 'dir-'.$p->ID;
        $raw=(string)$p->post_content;
        $addr=(string)get_post_meta($p->ID, '_address', true);
        $phone=(string)get_post_meta($p->ID, '_phone', true);
        $web=(string)get_post_meta($p->ID, '_website', true);
        if ($addr==='') { $addr=self::paragraph($raw,'Adres:'); }
        if ($phone==='') { $phone=self::paragraph($raw,'Telefon:'); }
        if (!preg_match('~^https://~i', $web)) { $web=''; }
        return array(
            'id'=>$id,
            'directorist_id'=>(int)$p->ID,
            'title'=>get_the_title($p->ID),
            'topic'=>$topic,
            'province'=>$city,
            'district'=>self::district($p->ID,$city),
            'category'=>self::category_text($raw,$topic),
            'address'=>$addr,
            'phone'=>$phone,
            'url'=>$web,
            'approved'=>(string)get_post_meta($p->ID, '_hmt_editorial_approved', true) === '1',
            'advertiser'=>(string)get_post_meta($p->ID, '_hmt_advertiser', true) === '1',
            'ownership_verified'=>(int)get_post_meta($p->ID, '_hmt_claim_verified_user_id', true) > 0,
            'premium_plan_active'=>(string)get_post_meta($p->ID, '_hmt_premium_plan_active', true) === '1',
            'ad_contract_verified'=>(string)get_post_meta($p->ID, '_hmt_ad_contract_verified', true) === '1',
            'editorial_approval_verified'=>(string)get_post_meta($p->ID, '_hmt_editorial_approval_verified', true) === '1',
        );
    }
    private static function records($city,$topic,$preview) {
        $posts=self::directorist_posts($city,$topic,$preview);
        // WordPress publish state is authoritative. Never restore historic JSON when a listing is unpublished.
        usort($posts, static function ($a,$b) use ($topic) {
            $aId=self::legacy_number($a);$bId=self::legacy_number($b);
            if ($topic==='restaurants') {
                $rank=array(1=>0,14=>1,4=>2);
                $aRank=$rank[$aId]??100;$bRank=$rank[$bId]??100;
                if ($aRank!==$bRank) { return $aRank<=>$bRank; }
            }
            return $aId!==$bId ? $aId<=>$bId : strcmp((string)$a->post_title,(string)$b->post_title);
        });
        return array_map(static function ($p) use ($topic,$city) { return self::record($p,$topic,$city); }, $posts);
    }
    private static function food_kind($category) {
        // Keep the seven existing Restaurant cuisine filters compatible with the old cards.
        $c = function_exists('mb_strtolower') ? mb_strtolower((string)$category, 'UTF-8') : strtolower((string)$category);
        if (preg_match('/balık|deniz|fish/u', $c)) { return 'fish'; }
        if (preg_match('/pide|lahmacun/u', $c)) { return 'pide'; }
        if (preg_match('/kahvalt/u', $c)) { return 'breakfast'; }
        if (preg_match('/kafe|cafe|kahve|pastane/u', $c)) { return 'cafe'; }
        if (preg_match('/ev yemek|yöresel/u', $c)) { return 'home'; }
        if (preg_match('/köfte|ızgara|kebap|et lokanta|mangal/u', $c)) { return 'grill'; }
        return 'terrace';
    }
    public static function replace_topic_cards($html) {
        if (!self::allowed_context($html)) { return $html; }
        $topic = isset($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : '';
        if (!isset(self::TOPICS[$topic])) { return $html; }
        $preview=self::is_private_preview();
        $rows=self::records('zonguldak',$topic,$preview);
        // Empty categories remain empty. Falling back to legacy JSON would expose unpublished or deleted listings.
        $lang = self::turkish_zonguldak_route() ? 'tr' : (strpos($html,'lang="en"') !== false ? 'en' : 'tr');
        ob_start();
        foreach ($rows as $row) {
            ob_start();
            HMT_Zonguldak_Listing_Tier_300::render_card($row,$topic,$lang, $topic === 'restaurants' ? self::food_kind($row['category']) : '');
            $card=(string)ob_get_clean();
            $detail=get_permalink((int)$row['directorist_id']);
            // Basic research/free cards have no detail button. Only already-enhanced
            // cards (publisher-granted, editorial, or VERIFIED active commercial) do.
            $is_enhanced = strpos($card, 'hmtfood__card--enhanced') !== false;
            if ($is_enhanced && $detail && strpos($card,'hmtfood__actions') !== false) {
                $details_link='<a class="hmtfood__action--detail" href="'.esc_url($detail).'">'.esc_html($lang==='en'?'Business details':'İşletme Detayı').'</a>';
                $card=preg_replace('~(<div class="hmtfood__actions">)~', '$1'.$details_link, $card, 1);
            }
            echo $card;
        }
        $replacement=(string)ob_get_clean();
        if (!$rows) {
            $replacement='<p class="hmtfood__empty-message">'.esc_html($lang==='en'?'No published business listings in this category yet.':'Bu kategoride henüz yayımlanmış işletme bulunmuyor.').'</p>';
        }
        if ($replacement==='') { return $html; }
        // ONLY the normal directory grid. Upper/lower banners, intro, districts and footer untouched.
        $pattern='~(<section\b[^>]*class="[^"]*\bhmtfood__list\b[^"]*"[^>]*>.*?<div class="hmtfood__grid">)(.*?)(</div>\s*<p class="hmtfood__photo-note")~s';
        $did=0;
        $output=preg_replace_callback($pattern, static function($m)use($replacement,&$did){$did++;return $m[1].$replacement.$m[3];},$html,1);
        if ($did!==1 || !is_string($output)) { return $html; }
        // Keep the original heading and body; update the single directory result count only.
        $needle='~(<span class="hmtfood__result-count"[^>]*>).*?(</span>)~s';
        $newcount=count($rows).' '.($lang==='en'?'listings':'işletme');
        $output=preg_replace_callback($needle, static function($m)use($newcount){return $m[1].esc_html($newcount).$m[2];},$output,1);
        return is_string($output) ? self::turkish_card_labels($output) : $html;
    }
    // A single source of truth for detail-page eligibility: the real card tier
    // calculated by the pre-existing HMT renderer. Do not infer paid membership.
    private static function detail_profile($post_id) {
        $post = get_post((int)$post_id);
        if (!$post || $post->post_type !== 'at_biz_dir' || $post->post_status !== 'publish') { return array(); }
        if (!preg_match('~^hmt-zng-([0-9]{3})-~', (string)$post->post_name, $match)) { return array(); }
        if (!class_exists('HMT_Zonguldak_Listing_Tier_300')) { return array(); }
        $terms=wp_get_post_terms($post->ID,'at_biz_dir-category');
        if (!is_array($terms) || is_wp_error($terms)) { return array(); }
        $slugs=wp_list_pluck($terms,'slug');
        $topic='';
        foreach (self::TOPICS as $key=>$cfg) {
            if (in_array($cfg['cat'],$slugs,true)) { $topic=$key; break; }
        }
        if ($topic==='') { return array(); }
        $record=self::record($post,$topic,'zonguldak');
        // The existing class defines free/editorial/enhanced status. Reuse it;
        // never guess from a paid-sounding banner label or post author.
        ob_start();
        HMT_Zonguldak_Listing_Tier_300::render_card($record,$topic,'tr');
        $card=(string)ob_get_clean();
        if (strpos($card,'hmtfood__card--enhanced')===false) { return array(); }
        $label='GELİŞMİŞ İŞLETME PROFİLİ';
        if (preg_match('~<span[^>]*class="[^"]*hmtfood__listing-label[^"]*"[^>]*>(.*?)</span>~s',$card,$m)) {
            $label=trim(wp_strip_all_tags($m[1]));
        }
        $labels=array(
            'restaurants'=>'Restoranlar','accommodation'=>'Konaklama','medical'=>'Medikal',
            'pharmacies'=>'Eczaneler','private_clinics'=>'Özel Klinikler',
            'dentistry'=>'Diş Sağlığı','psychology'=>'Psikoloji','opticians'=>'Optikler',
            'hearing_aids'=>'İşitme Cihazları','transport'=>'Ulaşım',
            'shopping'=>'Alışveriş','economy'=>'Ekonomi & OSB'
        );
        $address=trim((string)$record['address']);
        $telephone=trim((string)$record['phone']);
        if ($address==='' && preg_match('~(?:^|[>\r\n])\s*Adres:\s*([^<\r\n]+)~iu',(string)$post->post_content,$ma)) {
            $address=sanitize_text_field($ma[1]);
        }
        if ($telephone==='' && preg_match('~(?:^|[>\r\n])\s*Telefon:\s*([^<\r\n]+)~iu',(string)$post->post_content,$mp)) {
            $telephone=sanitize_text_field($mp[1]);
        }
        $topic_label=$labels[$topic]??'İşletmeler';
        $category=trim((string)$record['category']);
        if ($category==='' || $category===ucwords(str_replace('_',' ',$topic))) { $category=$topic_label; }
        $photo='';$illustrative=false;
        $thumbnail_id=(int)get_post_thumbnail_id($post->ID);
        if ($thumbnail_id) { $photo=(string)wp_get_attachment_image_url($thumbnail_id,'large'); }
        if ($photo==='') {
            $photo=HMT_Zonguldak_Listing_Tier_300::photo_for($record['id'],$topic);
            $illustrative=true;
        }
        $district=trim((string)$record['district']);
        if ($district==='Ereğli') { $district='Karadeniz Ereğli'; }
        $website=(string)$record['url'];
        return array(
            'post_id'=>$post->ID,'title'=>get_the_title($post->ID),
            'topic'=>$topic,'topic_label'=>$topic_label,'category'=>$category,
            'district'=>$district,'address'=>$address,'phone'=>$telephone,
            'website'=>$website,'photo'=>$photo,'illustrative'=>$illustrative,
            'label'=>$label,'verified'=>(int)get_post_meta($post->ID,'_hmt_claim_verified_user_id',true)>0,
            'source'=>'directorist',
        );
    }
    public static function special_listing_template($template) {
        if (!self::test_installation() || is_admin() || !is_singular('at_biz_dir')) { return $template; }
        $id=(int)get_queried_object_id();
        $profile=self::detail_profile($id);
        if (!$profile) { return $template; }
        $file=plugin_dir_path(__FILE__).'includes/enhanced-detail-template.php';
        if (!is_readable($file)) { return $template; }
        $GLOBALS['hmt_enhanced_listing_profile']=$profile;
        return $file;
    }
    // Free/basic Zonguldak listings have no detailed profile. The Directorist
    // native URL may still be opened directly (search engines, old bookmarks,
    // external Directorist cards). Send visitors to the SAME business card in
    // the styled Zonguldak topic guide, never to the old English Directorist UI.
    // A temporary redirect ensures a later verified upgrade can use the same URL.
    public static function basic_listing_destination($post_id) {
        if (!self::test_installation() || !class_exists('HMT_Zonguldak_Listing_Tier_300')) { return ''; }
        $post=get_post((int)$post_id);
        if (!$post || $post->post_type!=='at_biz_dir' || $post->post_status!=='publish') { return ''; }
        if (!preg_match('~^hmt-zng-([0-9]{3})-~',(string)$post->post_name,$m)) { return ''; }
        // Enhanced, editor-selected and verified members keep the premium page.
        if (self::detail_profile($post->ID)) { return ''; }
        $terms=wp_get_post_terms($post->ID,'at_biz_dir-category');
        if (!is_array($terms) || is_wp_error($terms)) { return ''; }
        $slugs=wp_list_pluck($terms,'slug');
        foreach (self::TOPICS as $topic=>$settings) {
            if (in_array($settings['cat'],$slugs,true)) {
                $url=add_query_arg('hmt_konu',$topic,home_url('/sehirler/zonguldak/'));
                // The existing card renderer assigns this exact anchored id.
                return $url.'#hmt-zng-ZNG-'.$m[1];
            }
        }
        return '';
    }
    public static function redirect_basic_listing() {
        if (!self::test_installation() || is_admin() || !is_singular('at_biz_dir')) { return; }
        $destination=self::basic_listing_destination((int)get_queried_object_id());
        if ($destination==='') { return; }
        nocache_headers();
        wp_safe_redirect($destination,302,'HMT Zonguldak Rehberi');
        exit;
    }
    // Zonguldak design on the central directory screen: replaces the native
    // single-result Directorist frontend, NOT its records or its management UI.
    // Only active on the /hmt-test/ installation and page ID 1918.
    public static function render_all_businesses($atts=array()) {
        if (!self::test_installation() || !is_page(1918)) { return ''; }
        if (!post_type_exists('at_biz_dir') || !class_exists('HMT_Zonguldak_Listing_Tier_300')) {
            return '<p>İşletme rehberi şu anda erişilebilir değil.</p>';
        }
        $root=get_term_by('slug','zonguldak','at_biz_dir-location');
        if (!$root || is_wp_error($root)) { return '<p>Zonguldak işletmeleri henüz yüklenmedi.</p>'; }
        $posts=get_posts(array(
            'post_type'=>'at_biz_dir','post_status'=>'publish','posts_per_page'=>250,
            'no_found_rows'=>true,'suppress_filters'=>false,
            'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>array((int)$root->term_id),'include_children'=>true))
        ));
        if (!is_array($posts)) { $posts=array(); }
        usort($posts,static function($a,$b){return self::legacy_number($a)<=>self::legacy_number($b);});
        $items=array();
        $categories=array(
          'restaurants'=>'Restoranlar','accommodation'=>'Konaklama','medical'=>'Medikal',
          'pharmacies'=>'Eczaneler','private_clinics'=>'Özel Klinikler','dentistry'=>'Diş Sağlığı',
          'psychology'=>'Psikoloji','opticians'=>'Optikler','hearing_aids'=>'İşitme Cihazları',
          'transport'=>'Ulaşım','shopping'=>'Alışveriş','economy'=>'Ekonomi & OSB'
        );
        $districts=array();
        foreach($posts as $p) {
            if (!preg_match('/^hmt-zng-[0-9]{3}-/',(string)$p->post_name)) { continue; }
            $terms=wp_get_post_terms((int)$p->ID,'at_biz_dir-category');
            if (!is_array($terms) || is_wp_error($terms)) { continue; }
            $slugs=wp_list_pluck($terms,'slug');
            $topic='';
            foreach(self::TOPICS as $k=>$cfg) {if(in_array($cfg['cat'],$slugs,true)) {$topic=$k;break;}}
            if ($topic==='') { continue; }
            $r=self::record($p,$topic,'zonguldak');
            $district=($r['district']==='Ereğli'?'Karadeniz Ereğli':$r['district']);
            if($district!=='') {$districts[$district]=true;}
            ob_start();
            HMT_Zonguldak_Listing_Tier_300::render_card($r,$topic,'tr', $topic==='restaurants'?self::food_kind($r['category']):'');
            $card=(string)ob_get_clean();
            $card=str_replace('İşletmemi sahiplen','İşletmeni Sahiplen',$card);
            if (function_exists('hmt_claim_link_for_listing')) {
                $claim_url=add_query_arg('listing_id',(int)$p->ID,home_url('/isletme-sahiplen-basvuru/'));
                $card=preg_replace('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s','<a class="hmtfood__claim" href="'.esc_url($claim_url).'">İşletmeni Sahiplen →</a>',$card,1);
            }
            if (strpos($card,'hmtfood__card--enhanced')!==false) {
                $link=get_permalink((int)$p->ID);
                if ($link && strpos($card,'hmtfood__actions')!==false) {
                    $card=preg_replace('~(<div class="hmtfood__actions">)~','$1<a class="hmtfood__action--detail" href="'.esc_url($link).'">İşletme Detayı</a>',$card,1);
                }
            }
            $items[]=array('topic'=>$topic,'category'=>$categories[$topic],
                'district'=>$district,'title'=>(string)$r['title'],'card'=>$card);
        }
        ksort($districts,SORT_LOCALE_STRING);
        ob_start();
        include plugin_dir_path(__FILE__).'includes/all-businesses-zonguldak.php';
        return (string)ob_get_clean();
    }
    // Read-only provider for future province templates. Does NOT create/modify province pages.
    public static function province_business_records($province_slug, $topic_slug, $include_drafts=false) {
        if (!self::test_installation() || !post_type_exists('at_biz_dir')) { return array(); }
        $city=sanitize_title((string)$province_slug);
        $topic=sanitize_key((string)$topic_slug);
        if (!isset(self::TOPICS[$topic]) || $city==='') { return array(); }
        $preview=$include_drafts && current_user_can('manage_options');
        return self::records($city,$topic,$preview);
    }
}
add_action('init', array('HMT_Directorist_Topic_Bridge_100','boot'), 20);
// Future regional templates may call this function without changing Zonguldak renderer.
if (!function_exists('hmt_directorist_get_businesses')) {
    function hmt_directorist_get_businesses($province_slug, $topic_slug) {
        return HMT_Directorist_Topic_Bridge_100::province_business_records($province_slug,$topic_slug,false);
    }
}
