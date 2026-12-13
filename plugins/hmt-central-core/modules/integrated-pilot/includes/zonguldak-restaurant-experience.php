<?php
if (!defined('ABSPATH')) { exit; }
/**
 * HMT Zonguldak restaurant experience (test-only), using existing research records.
 * All paid/editorial permissions must come from actual verified provider flags;
 * never infer from the former mock display plan or Google star ratings.
 */
final class HMT_Zonguldak_Restaurant_Experience_220 {
    private static function test_site() {
        return (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null);
    }
    private static function records($city = 'zonguldak') {
        // A published Directorist primary is the source of truth for all cities.
        if (!class_exists('HMT_Directorist_Topic_Bridge_100')) return array();
        $rows=HMT_Directorist_Topic_Bridge_100::province_business_records($city,'restaurants',false);
        foreach ($rows as &$row) $row['listing_id']=(int)$row['directorist_id'];
        unset($row);
        return $rows;
    }
    private static function picture($kind) {
        return plugins_url('assets/zonguldak-food/' . $kind . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }
    private static function kind($category) {
        $c = function_exists('mb_strtolower') ? mb_strtolower((string) $category, 'UTF-8') : strtolower((string) $category);
        if (preg_match('/balık|deniz|fish/u', $c)) {return 'fish';}
        if (preg_match('/pide|lahmacun/u', $c)) {return 'pide';}
        if (preg_match('/kahvalt/u', $c)) {return 'breakfast';}
        if (preg_match('/kafe|cafe|kahve|pastane/u', $c)) {return 'cafe';}
        if (preg_match('/ev yemek|yöresel/u', $c)) {return 'home';}
        if (preg_match('/köfte|ızgara|kebap|et lokanta|mangal/u', $c)) {return 'grill';}
        return 'terrace';
    }
    private static function slug($s) { $s=(string)$s; if ($s==='Ereğli') { $s='Karadeniz Ereğli'; } return sanitize_title($s); }
    private static function paid($r) { return ($r['advertiser'] ?? false) === true && ($r['ad_contract_verified'] ?? false) === true; }
    private static function editorial($r) { return ($r['approved'] ?? false) === true && ($r['editorial_approval_verified'] ?? false) === true; }
    /** Only verified current status qualifies a shared-city business for a named showcase. */
    private static function verified_showcases($records, $lang) {
        $picked = array();
        $kinds = array(HMT_Zonguldak_Listing_Tier_300::MODEL_HMT=>'editorial', HMT_Zonguldak_Listing_Tier_300::MODEL_SPONSOR=>'sponsor', HMT_Zonguldak_Listing_Tier_300::MODEL_MONTHLY=>'monthly');
        foreach ($records as $row) {
            if (empty($row['id']) || empty($row['listing_id']) || isset($picked[$row['id']])) continue;
            $status = HMT_Zonguldak_Listing_Tier_300::resolve($row, 'restaurants', $lang);
            $kind = $kinds[$status['model'] ?? ''] ?? '';
            if ($kind !== '') $picked[$row['id']] = $kind;
            if (count($picked) >= 5) break;
        }
        return $picked;
    }
    private static function card($r, $lang, $city = 'zonguldak') {
        if ($city!=='zonguldak' && ($r['category']??'')==='Restaurants') $r['category']=$lang==='en'?'Restaurants':'Restoranlar';
        ob_start(); HMT_Zonguldak_Listing_Tier_300::render_card($r, 'restaurants', $lang, self::kind($r['category'] ?? ''), $city); $html=(string)ob_get_clean();
        // Same canonical ownership adapter as the accepted shared accommodation cards.
        // Retain the original Zonguldak card path and verified-owner visibility.
        if ($city!=='zonguldak' && !empty($r['listing_id']) && function_exists('hmt_claim_link_for_listing')) {
            $claim=hmt_claim_link_for_listing((int)$r['listing_id'],$lang);
            if (is_string($claim) && $claim!=='') {
                $html=preg_replace_callback('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s',static function()use($claim){return $claim;},$html,1);
            }
        }
        if ($lang==='en' && !empty($r['listing_id']) && class_exists('HMT_Directorist_Topic_Bridge_100')) {
            $id=(int)$r['listing_id']; $detail=HMT_Directorist_Topic_Bridge_100::listing_url($id,'en');
            if ($detail && strpos($html,'hmtfood__action--detail')!==false) $html=preg_replace_callback('~(<a class="hmtfood__action--detail" href=")[^"]*(">)~',static function($m)use($detail){return $m[1].esc_url($detail).$m[2];},$html,1);
        } echo $html;
    }
    /** Real enterprise names in an HMT-funded visibility program; no invented payment. */
    private static function real_showcase($records,$id,$kind,$lang,$contact,$headline='',$city='zonguldak') {
        $en=$lang==='en';$row=null;
        foreach($records as $candidate){if(($candidate['id']??'')===$id){$row=$candidate;break;}}
        if(!$row){return;}
        if ($city !== 'zonguldak') {
            $status = HMT_Zonguldak_Listing_Tier_300::resolve($row, 'restaurants', $lang);
            $models = array('editorial'=>HMT_Zonguldak_Listing_Tier_300::MODEL_HMT, 'sponsor'=>HMT_Zonguldak_Listing_Tier_300::MODEL_SPONSOR, 'monthly'=>HMT_Zonguldak_Listing_Tier_300::MODEL_MONTHLY);
            if (empty($row['listing_id']) || !isset($models[$kind]) || ($status['model']??'') !== $models[$kind]) return;
        }
        $name=sanitize_text_field((string)$row['title']);
        $district=sanitize_text_field((string)($row['district']??''));
        $district= $district==='Ereğli'?'Karadeniz Ereğli':$district;
        $category=sanitize_text_field((string)($row['category']??''));
        $address=sanitize_text_field((string)($row['address']??''));
        $phone=preg_replace('/[^0-9+]/','',(string)($row['phone']??''));
        if(strlen($phone)<7 || strlen($phone)>16){$phone='';}
        $city_label = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)['tr'] ?? ucfirst($city)) : ucfirst($city));
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', '.$city_label.', Türkiye');
        $art=$city==='zonguldak'?plugins_url('assets/zonguldak-business-art/'.strtolower($id).'.webp',dirname(__DIR__).'/hmt-integrated-pilot.php'):self::picture(self::kind($category));
        $type= $kind==='sponsor'?'sponsor':($kind==='monthly'?'monthly':'editorial');
        $labels=array(
           'editorial'=>$en?'HELLO MY EDITORIAL PICK':'HELLO MY ÖNERİYOR',
           'sponsor'=>$en?'HMT-FUNDED PROMOTION':'SPONSORLU TANITIM',
           'monthly'=>$en?'MONTHLY PLAN BENEFITS':'AYLIK ÜYELİK AVANTAJLARI'
        );
        $messages=array(
           'editorial'=>$en?'Hello My curated local pick':'Hello My Türkiye editoryal seçkisi',
           'sponsor'=>$en?'Featured business visibility':'Öne çıkan işletme tanıtımı',
           'monthly'=>$en?'Rich business profile with more details':'Daha kapsamlı işletme profili'
        );
        $cta=add_query_arg(array('hmt_basvuru'=>$kind==='monthly'?'aylik-uyelik':'reklam','hmt_konu'=>'restaurants'),$contact);
        echo '<article class="hmtfood__featured-card hmtfood__featured-card--'.esc_attr($type).' hmtfood__featured-card--business">';
        $art_fallback=self::picture(self::kind($category));
        echo '<img src="'.esc_url($art).'" data-fallback="'.esc_url($art_fallback).'" loading="eager" decoding="async" alt="'.esc_attr($en?'Representative food artwork, not a business photo':'İşletmeye ait olmayan temsili yemek görseli').'">';
        echo '<span>'.esc_html($labels[$kind]).'</span><div class="hmtfood__showcase-body">';
        echo '<h3>'.esc_html($name).'</h3><p class="hmtfood__showcase-meta">'.esc_html($district.' · '.$category).'</p>';
        echo '<p class="hmtfood__showcase-note">'.esc_html($messages[$kind]).'</p>';
        if($address!==''){echo '<p class="hmtfood__showcase-address">'.esc_html($address).'</p>';}
        echo '<div class="hmtfood__showcase-actions">';
        if($phone!==''){echo '<a href="tel:'.esc_attr($phone).'">'.esc_html($en?'Call':'Ara').'</a>';}
        echo '<a href="'.esc_url($map).'" target="_blank" rel="noopener noreferrer">'.esc_html($en?'Map':'Yol Tarifi').'</a>';
        echo '</div>';
        if($kind==='monthly'){echo '<a class="hmtfood__featured-link" href="'.esc_url($cta).'">'.esc_html($en?'See monthly plan features':'Aylık üyelik avantajlarını gör').' →</a>';}
        else {echo '<a class="hmtfood__featured-link" href="#hmtfood-list">'.esc_html($en?'Explore the directory':'Rehberde keşfet').' →</a>';}
        echo '</div></article>';
    }
    /** Shared visual membership / advertising comparison. No paid status is implied. */
    public static function membership($lang, $contact, $topic_label = '', $city_name = 'Zonguldak') {
        $loc = function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : ($city_name . '’da');
        $en = $lang === 'en';
        // Restaurant-only membership conversion section. No invented subscriber or advertising status.
        echo '<section class="hmtfood__membership" id="hmtfood-membership"><div class="hmtfood__membership-intro"><span>HELLO MY TÜRKİYE</span><h2>'.esc_html($en?'Turn discovery into business opportunity':'İşletmenizi keşfedilen bir markaya dönüştürün').'</h2><p>'.esc_html(($en?'Give visitors a reason to choose you: accurate details, a rich profile and a clear path to call or visit. You can start with a free listing.':($topic_label !== '' ? 'İşletmenizi ' . $loc . ' hizmet arayan ziyaretçilere tanıtın. Ücretsiz kayıttan zengin profile kadar bilgilerinizi güncel tutun ve ulaşımı kolaylaştırın.' : 'İşletmenizi ' . $loc . ' restoran arayan kişilerin karşısına çıkarın. Ücretsiz kayıttan profesyonel profile ve şeffaf sponsorlu vitrine kadar görünürlüğünüzü geliştirin. Arama, harita ve web bağlantılarıyla müşterilerin size ulaşmasını kolaylaştırın.'))).'</p><p class="hmtfood__membership-trust">'.esc_html($en?'Paid promotion is separate from the independent Hello My editorial selection. Visibility does not guarantee clicks, bookings or customers.':'Ücretli reklam ile bağımsız Hello My editör seçkisi ayrı sistemlerdir. Tanıtım, tıklama veya müşteri garantisi değildir.').'</p></div><div class="hmtfood__membership-steps">';
        $plans=$en?array(
            array('01','Free listing','Get discovered','Business name, district, category, phone and directions; a standard listing without paid placement.'),
            array('02','Claimed / enhanced profile','Build trust','Owner-managed description, working hours, website and photo gallery, once verified and enabled.'),
            array('03','Hello My editorial pick','Earn the recommendation','Independent editorial review with clear selection criteria. Cannot be purchased.'),
            array('04','Sponsored promotion','Gain prominent placement','Larger visual placement, clearly marked Advertisement, campaign message and measurable visit links when activated.')
        ):array(
            array('01','Ücretsiz Üyelik','Müşteriler sizi bulabilsin','İşletme adı, ilçe, kategori, telefon ve yol tarifiyle standart rehber kaydı. Ücretli vitrin içermez.'),
            array('02','Sahiplenilmiş / Gelişmiş Profil','İşletmeniz profesyonel görünsün','Sahiplik doğrulaması sonrasında işletme açıklaması, çalışma saatleri, web sitesi ve fotoğraf galerisi yönetimi.'),
            array('03','Hello My Öneriyor','Bağımsız seçkiyle güven kazanın','Açık seçim ölçütleriyle bağımsız editör incelemesi. Ücret karşılığında bu unvan satın alınamaz.'),
            array('04','Sponsorlu Tanıtım','Dikkat çekin, doğrudan ulaşılın','Belirgin reklam vitrini, büyük görsel, kampanya bağlantısı ve ilgili sayfalarda yerleşim. Ölçüm etkinleştirildiğinde gösterim ve tıklama raporları sunulabilir.')
        );
        foreach($plans as $plan){$index=(int)$plan[0];$cta=$en?array(1=>'Request free listing',2=>'Ask about a richer profile',3=>'How are picks selected?',4=>'Ask about advertising'):array(1=>'Ücretsiz başvur',2=>'Profilini güçlendir',3=>'Seçki koşullarını öğren',4=>'Reklam teklifi iste');echo '<article class="hmtfood__plan"><span class="hmtfood__plan-number">'.esc_html($plan[0]).'</span><h3>'.esc_html($plan[1]).'</h3><strong class="hmtfood__plan-benefit">'.esc_html($plan[2]).'</strong><p>'.esc_html($plan[3]).'</p><a class="hmtfood__plan-cta" href="'.esc_url($contact).'">'.esc_html($cta[$index]).' →</a></article>'; }
        echo '</div><div class="hmtfood__membership-cta"><strong>'.esc_html($en?'Why promote with Hello My?':'Neden Hello My Türkiye’de tanıtım?').'</strong><p>'.esc_html($en?'Visitors can discover your category, compare options and use direct call or map links. Paid visibility is labelled transparently; views and clicks can be measured after analytics is enabled.':'Ziyaretçi ilçeye ve kategoriye göre işletmenizi bulur; telefon, web ve yol tarifiyle size ulaşabilir. Sponsorlu alanlar şeffaf biçimde etiketlenir. Analitik sistemi etkinleştirildiğinde gösterim ve tıklamalar raporlanabilir.').'</p><a class="hmtfood__contact-cta" href="'.esc_url($contact).'">'.esc_html($en?'Contact us about promotion':'İşletmem için uygun tanıtımı sor').' →</a></div></section>';
    }
    public static function render($city,$topic,$lang){
        $is_shared = $city !== 'zonguldak' && class_exists('HMT_Registry') && !empty(HMT_Registry::province($city)['shared_guide']);
        if (!$is_shared && $topic==='restaurants') {
            $is_shared=(bool)apply_filters('hmt_integrated_renderer_selected',false,$city,$lang,[],$topic);
        }
        if(!self::test_site() || ($city!=='zonguldak' && !$is_shared) || $topic!=='restaurants' || !in_array($lang,array('tr','en'),true)){return false;}
        $en=$lang==='en';
        $total_count = ($city !== 'zonguldak' && class_exists('HMT_Directorist_Topic_Bridge_100') && method_exists('HMT_Directorist_Topic_Bridge_100', 'shared_business_count'))
            ? HMT_Directorist_Topic_Bridge_100::shared_business_count($city, 'restaurants') : 0;
        $paged_mode = $total_count > 60;
        if ($paged_mode) {
            $paged_res = HMT_Directorist_Topic_Bridge_100::shared_business_page($city, 'restaurants', '', '', 1, 24);
            $records = $paged_res['rows'];
            $total_count = (int) $paged_res['total'];
            $total_pages = (int) $paged_res['pages'];
        } else {
            $records = self::records($city);
            $total_count = count($records);
            $paged_mode = $total_count > 60;
            $total_pages = $paged_mode ? (int) ceil($total_count / 24) : 1;
        }
        $city_name=$city==='zonguldak'?'Zonguldak':(HMT_Registry::province($city)[$lang]??ucfirst($city));
        $contact=home_url($en?'/en/contact-us/':'/iletisim/');
        $districts=$city==='zonguldak'
            ?array('Merkez','Karadeniz Ereğli','Çaycuma','Devrek','Kozlu','Kilimli','Alaplı','Gökçebey')
            :(array)(HMT_Registry::province($city)['districts']??array('Merkez'));
        wp_enqueue_script('hmt-zonguldak-food',plugins_url('assets/zonguldak-food.js',dirname(__DIR__).'/hmt-integrated-pilot.php'),array(),'1.0.2',true);
        echo '<section class="hmtfood" id="hmtip-topic-guide" data-hmt-restaurants-directorist="1" aria-label="'.esc_attr($en?$city_name . ' dining discovery':$city_name . ' lezzet keşfi').'">';
        echo '<div class="hmtfood__intro"><span>'.esc_html($en?'LOCAL FOOD & DRINK':'KARADENİZ LEZZETLERİ').'</span><h2>'.esc_html($en?$city_name . ' restaurant and food guide':$city_name . ' Lezzet Durakları').'</h2><p>'.esc_html($en?'Discover restaurants by district and cuisine, then call or get directions.':'İlçe ve lezzet türüne göre gerçek restoran kayıtlarını keşfet; tek dokunuşla ara veya yol tarifi al.').'</p><div class="hmtfood__stats"><b>'.(int)$total_count.'</b> '.esc_html($en?'restaurant listings':'restoran kaydı').' <span>·</span> <b>' . count($districts) . '</b> '.esc_html($en?'districts':'ilçe').'</div><div class="hmtfood__intro-actions"><a href="#hmtfood-list">'.esc_html($en?'Explore restaurants':'Restoranları keşfet').'</a><a href="#hmtfood-membership">'.esc_html($en?'Promote your business':'İşletmeni öne çıkar').'</a></div></div>';
        echo '<nav class="hmtfood__filter" aria-label="'.esc_attr($en?'Filter businesses':'İşletmeleri filtrele').'">';
        echo '<div class="hmtfood__filter-row"><strong>'.esc_html($en?'By district':'İlçeye göre keşfet').'</strong><div class="hmtfood__pills" data-group="district"><button type="button" class="is-active" data-filter="all" aria-pressed="true">'.esc_html($en?'All':'Tümü').'</button>';
        foreach($districts as $d){echo '<button type="button" data-filter="'.esc_attr(self::slug($d)).'" aria-pressed="false">'.esc_html($d).'</button>';}
        echo '</div></div><div class="hmtfood__filter-row"><strong>'.esc_html($en?'By cuisine':'Lezzet kategorileri').'</strong><div class="hmtfood__pills" data-group="food"><button type="button" class="is-active" data-filter="all" aria-pressed="true">'.esc_html($en?'All':'Tümü').'</button>';
        $categories=array('fish'=>array('Balık & Deniz','Fish & Seafood'),'grill'=>array('Izgara & Köfte','Grill & Köfte'),'pide'=>array('Pide & Lahmacun','Pide'),'breakfast'=>array('Kahvaltı','Breakfast'),'home'=>array('Ev Yemekleri','Home cooking'),'cafe'=>array('Kafe','Cafés'),'terrace'=>array('Diğer','Other'));
        foreach($categories as $key=>$text){echo '<button type="button" data-filter="'.esc_attr($key).'" aria-pressed="false">'.esc_html($text[$en?1:0]).'</button>';}
        echo '</div></div></nav>';
        echo '<section class="hmtfood__featured"><div class="hmtfood__section-head"><h2>'.esc_html($en?'Discover featured placements':(function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : $city_name . '’da') . ' Öne Çıkan Lezzet Alanları').'</h2><span>'.esc_html($en?'Directory · editorial pick · HMT-supported feature':'Temel rehber · HMT seçkisi · HMT destekli vitrin').'</span></div>';
        echo '<div class="hmtfood__featured-grid">';
        // Two real HMT-funded showcases plus the free-entry path for any business.
        if ($city === 'zonguldak') {
            self::real_showcase($records,'ZNG-001','editorial',$lang,$contact,'',$city);
            self::real_showcase($records,'ZNG-014','sponsor',$lang,$contact,'',$city);
        } else {
            $verified = self::verified_showcases($records, $lang);
            foreach (array_slice($verified, 0, 2, true) as $id => $kind) self::real_showcase($records,$id,$kind,$lang,$contact,'',$city);
        }
        echo '<article class="hmtfood__featured-card hmtfood__featured-card--free"><img src="'.esc_url(self::picture('grill')).'" alt="'.esc_attr($en?'Food category illustration':'Yemek türünü temsil eden görsel').'" loading="lazy"><span>'.esc_html($en?'FREE DIRECTORY ENTRY':'ÜCRETSİZ REHBER KAYDI').'</span><div><h3>'.esc_html($en?'Let customers find your business':'İşletmeniz keşfedilsin').'</h3><p>'.esc_html($en?'Business name, district, category, call and map links':'İşletme adı, ilçe, kategori, arama ve harita erişimi').'</p><a class="hmtfood__featured-link" href="'.esc_url($contact).'">'.esc_html($en?'Request free entry':'Ücretsiz kayıt iste').' →</a></div></article>';
        echo '</div></section>';
        // Factual, searchable editorial introduction separates the commercial showcase from listings.
        echo '<section class="hmtfood__gastronomy" aria-labelledby="hmtfood-gastronomy-heading">';
        echo '<span class="hmtfood__gastronomy-kicker">'.esc_html($en?'GASTRONOMY':'GASTRONOMİ').'</span>';
        $loc_city = function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : ($city_name . '’da');
        $gastro_h = $en ? ('What to look for in ' . $city_name . ' cuisine') : ($city_name . ' sofrasında ne aranır?');
        if ($city === 'zonguldak') {
            $gp1 = $en
                ? 'Start exploring the local cuisine with uğmaç soup and malay. Uğmaç is a flour-based soup, while malay is a traditional cornmeal dish. These are not offered by every restaurant, so ask home-style eateries what is being cooked that day.'
                : 'Yöre mutfağını tanımaya uğmaç çorbası ve malayla başlayabilirsiniz. Uğmaç, unla yapılan bir çorba. Malay ise mısır unu kullanılan geleneksel yemeklerden. Her restoranda bulunmadıkları için özellikle ev yemekleri yapan lokantalara o gün ne piştiğini sormak iyi bir başlangıç.';
            $gp2 = $en
                ? 'If you plan to eat near the coast, choose somewhere close to the area you will visit that day in central Zonguldak, Ereğli or Filyos. Around Devrek and Çaycuma, a stop in the district centre can combine lunch with local shopping.'
                : 'Kıyıda yemek planlıyorsanız merkez, Ereğli ve Filyos’ta o gün gezeceğiniz bölgeye yakın bir yer seçin. Devrek ve Çaycuma tarafında ilçe çarşısına uğramak, öğle yemeğini yerel alışverişle birleştirmek için daha rahat bir seçenek.';
        } elseif ($city === 'bartin') {
            $gp1 = $en
                ? 'Bartın cuisine blends Black Sea seafood with traditional home-style dishes. Around Amasra and İnkumu, fresh seasonal fish and the famous colourful Amasra salad are staples, while central Bartın eateries serve pumpum soup, pirinçli mantı and walnut-filled desserts.'
                : 'Bartın mutfağı, Karadeniz balıkçılığı ile köklü ev yemeklerini bir araya getirir. Amasra ve İnkumu kıyılarında mevsim balıkları ile zengin Amasra salatası öne çıkarken, merkezdeki esnaf lokantalarında pumpum çorbası, Bartın usulü pirinçli mantı ve cevizli yöresel hamur işleri bulunur.';
            $gp2 = $en
                ? 'Plan coastal meals in Amasra, Çakraz or İnkumu around your sightseeing route, and pair a lunch break in central Bartın or Ulus with a stroll through local markets and historic streets.'
                : 'Deniz kenarında yemek için Amasra, Çakraz veya İnkumu rotasını tercih edebilir; merkezde ve Ulus çevresinde öğle yemeğini tarihî çarşı ve Galla Pazarı gezisiyle birleştirebilirsiniz.';
        } else {
            $gp1 = $en
                ? ('Explore regional flavours and everyday local eateries across ' . $city_name . '. Ask home-style restaurants about daily seasonal dishes and regional specialities.')
                : ($loc_city . ' yöresel lezzetleri ve günlük ev yemeklerini esnaf lokantalarında keşfedebilirsiniz. Mevsimlik yemekler için günün menüsünü sormak iyi bir başlangıçtır.');
            $gp2 = $en
                ? ('Use the district filters below to find dining options near your sightseeing route in ' . $city_name . '.')
                : ('İlçe filtrelerini kullanarak gezi rotanıza en yakın restoran ve kafe seçeneklerini kolayca karşılaştırabilirsiniz.');
        }
        echo '<h2 id="hmtfood-gastronomy-heading">'.esc_html($gastro_h).'</h2>';
        echo '<p>'.esc_html($gp1).'</p><p>'.esc_html($gp2).'</p>';
        echo '</section>';
        $visible_records = $paged_mode ? array_slice($records, 0, 24) : $records;
        $grid_attrs = $paged_mode ? ' data-hmt-paged="1" data-hmt-city="'.esc_attr($city).'" data-hmt-topic="restaurants" data-hmt-lang="'.esc_attr($lang).'" data-hmt-page="1" data-hmt-pages="'.(int)$total_pages.'" data-hmt-endpoint="'.esc_url(rest_url('hmt/v1/directory')).'"' : '';
        echo '<section class="hmtfood__list" id="hmtfood-list"><div class="hmtfood__section-head"><h2>'.esc_html($en?$city_name . ' restaurant directory':$city_name . ' Lezzet Durakları').'</h2><span class="hmtfood__result-count" aria-live="polite">'.(int)$total_count.' '.esc_html($en?'listings':'işletme').'</span></div><div class="hmtfood__grid"'.$grid_attrs.'>';
        foreach($visible_records as $record){self::card($record,$lang,$city);}
        echo '</div>';
        if ($paged_mode) { echo '<div class="hmtfood__pager" style="margin-top:16px;text-align:center"><button type="button" class="hmtfood__load-more button">'.esc_html($en?'Load more listings':'Daha fazla işletme göster').'</button></div>'; }
        echo '<p class="hmtfood__photo-note">'.esc_html($en?'Dining images illustrate categories, not particular businesses. Please confirm details before visiting.':'Yemek fotoğrafları işletmelere ait değildir; lezzet kategorilerini temsil eder. Gitmeden önce bilgileri teyit ediniz.').'</p><p class="hmtfood__empty" hidden>'.esc_html($en?'No businesses match the selected filters.':'Bu filtrelere uygun işletme bulunamadı.').'</p></section>';
        // One unified membership component for all eligible business guides.
        self::membership($lang, $contact, '', $city_name);
        // A distinct second showcase before the district explorer. These are placement
        // opportunities, NOT claims that any named business already purchased a plan.
        if ($city === 'zonguldak' || count($verified) > 2) {
        echo '<section class="hmtfood__secondary-showcase" aria-labelledby="hmtfood-secondary-heading">';
        echo '<div class="hmtfood__section-head"><h2 id="hmtfood-secondary-heading">'.esc_html($en?'Grow your business with Hello My':'İşletmenizi Hello My ile öne çıkarın').'</h2><span>'.esc_html($en?'Three different ways to be noticed':'Üç farklı görünürlük seçeneği').'</span></div>';
        echo '<div class="hmtfood__featured-grid">';
        // Bottom showcase offers different businesses from the upper 001/014 pair.
        if ($city === 'zonguldak') {
            self::real_showcase($records,'ZNG-003','editorial',$lang,$contact,'',$city);
            self::real_showcase($records,'ZNG-005','sponsor',$lang,$contact,'',$city);
            self::real_showcase($records,'ZNG-004','monthly',$lang,$contact,'',$city);
        } else {
            foreach (array_slice($verified, 2, 3, true) as $id => $kind) self::real_showcase($records,$id,$kind,$lang,$contact,'',$city);
        }
        echo '</div></section>';
        }
        // A distinct second showcase before the district explorer. These are placement
        // opportunities, NOT claims that any named business already purchased a plan.
        $dist_cnt = count($districts);
        echo '<section class="hmtfood__districts"><h2>'.esc_html($en?('Taste discovery across ' . $dist_cnt . ' districts'):($dist_cnt . ' İlçede Lezzet Keşfi')).'</h2><p>'.esc_html($en?'Choose a district above to filter all restaurant cards, without creating separate district pages.':'Yukarıdaki ilçe düğmelerinden seçim yaparak restoran kartlarını filtreleyebilirsin; ayrı ilçe sayfası açılmıyor.').'</p><div class="hmtfood__district-grid">';
        foreach($districts as $d){$count=0;foreach($records as $r){if(self::slug($r['district']??'')===self::slug($d)){$count++;}} echo '<button type="button" data-district-select="'.esc_attr(self::slug($d)).'">'.esc_html($d).'<small>'.(int)$count.' '.esc_html($en?'listings':'işletme').'</small></button>';}
        echo '</div></section>';
        echo '<section class="hmtfood__tastes"><h2>'.esc_html($en?'What to eat in ' . $city_name:(function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : $city_name . '’da') . ' Ne Yenir?').'</h2><div class="hmtfood__taste-grid">';
        foreach(array(array('fish','Balık çeşitleri','Seafood'),array('pide','Pide ve hamur işleri','Pide & pastries'),array('home','Yöresel ev yemekleri','Regional meals')) as $i){echo '<article><img src="'.esc_url(self::picture($i[0])).'" loading="lazy" alt="'.esc_attr($en?'Illustrative local cuisine':'Temsili yöresel yemek fotoğrafı').'"><strong>'.esc_html($i[$en?2:1]).'</strong></article>';}
        echo '</div></section>';
        // Revenue partners are always explicitly disclosed. This is not a local-business sponsorship.
        echo '<section class="hmtfood__partners"><div class="hmtfood__section-head"><h2>'.esc_html($en?'Plan your journey':'Yolculuğunu Planla').'</h2></div><div class="hmtfood__partner-grid">';
        $partners=array(
            array('Bilet.com','https://www.bilet.com/?referrer=B69AC2F93','transport',$en?'Transport tickets':'Ulaşım ve bilet seçenekleri'),
            array('GetYourGuide','https://www.getyourguide.com/?partner_id=5XYKUXC','events',$en?'Tours and activities':'Tur ve deneyimler')
        );
        foreach($partners as $partner){
            $photo=plugins_url('assets/zonguldak-hmt-original/'. $partner[2] .'.webp',dirname(__DIR__).'/hmt-integrated-pilot.php');
            echo '<a href="'.esc_url($partner[1]).'" class="hmtfood__partner" target="_blank" rel="sponsored nofollow noopener noreferrer"><img loading="lazy" src="'.esc_url($photo).'" alt="'.esc_attr($en?'Illustrative travel graphic':'Temsili seyahat görseli').'"><span><small>'.esc_html($en?'Affiliate link':'Ortaklık bağlantısı').'</small><strong>'.esc_html($partner[0]).'</strong><em>'.esc_html($partner[3]).' ↗</em></span></a>';
        }
        echo '</div><div class="hmtfood__unsold-ad"><div><strong>'.esc_html($en?'Make your business visible':'İşletmeniz görünür olsun').'</strong><p>'.esc_html($en?'Showcase your brand with an image, message and clear call to action once an advertising agreement is active.':'Reklam anlaşmanız etkinleştiğinde güçlü görseller, kampanya mesajı ve ziyaret bağlantısıyla öne çıkın.').'</p></div><div><strong>'.esc_html($en?'More attention for your business':'Daha çok dikkat çeken vitrin').'</strong><p>'.esc_html($en?'A clearly labelled paid placement, separate from our independent editorial choices.':'Bağımsız editör seçkisinden ayrı, açıkça Reklam olarak işaretlenen ücretli tanıtım alanı.').'</p></div></div></section></section>';
        return true;
    }
}
