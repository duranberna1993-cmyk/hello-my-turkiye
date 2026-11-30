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
    private static function records() {
        $file = __DIR__ . '/zonguldak-73-candidates.json';
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();
        $records = array_values(array_filter(is_array($data) ? $data : array(), static function($row) {
            return is_array($row) && ($row['topic'] ?? '') === 'restaurants' && !empty($row['title']);
        }));
        // Keep three publisher-selected showcases together before compact basic cards.
        // Do not duplicate them or change their actual source records.
        $rank = array('ZNG-001'=>0,'ZNG-014'=>1,'ZNG-004'=>2);
        usort($records, static function($a,$b) use ($rank) {
            $ra = $rank[(string)($a['id']??'')] ?? 100;
            $rb = $rank[(string)($b['id']??'')] ?? 100;
            if($ra !== $rb){return $ra <=> $rb;}
            return strcmp((string)($a['id']??''),(string)($b['id']??''));
        });
        return $records;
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
    private static function card($r, $lang) {
        HMT_Zonguldak_Listing_Tier_300::render_card($r, 'restaurants', $lang, self::kind($r['category'] ?? ''));
    }
    /** Real enterprise names in an HMT-funded visibility program; no invented payment. */
    private static function real_showcase($records,$id,$kind,$lang,$contact,$headline='') {
        $en=$lang==='en';$row=null;
        foreach($records as $candidate){if(($candidate['id']??'')===$id){$row=$candidate;break;}}
        if(!$row){return;}
        $name=sanitize_text_field((string)$row['title']);
        $district=sanitize_text_field((string)($row['district']??''));
        $district= $district==='Ereğli'?'Karadeniz Ereğli':$district;
        $category=sanitize_text_field((string)($row['category']??''));
        $address=sanitize_text_field((string)($row['address']??''));
        $phone=preg_replace('/[^0-9+]/','',(string)($row['phone']??''));
        if(strlen($phone)<7 || strlen($phone)>16){$phone='';}
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', Zonguldak, Türkiye');
        $art=plugins_url('assets/zonguldak-business-art/'.strtolower($id).'.webp',dirname(__DIR__).'/hmt-integrated-pilot.php');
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
    public static function membership($lang, $contact, $topic_label = '') {
        $en = $lang === 'en';
        // Restaurant-only membership conversion section. No invented subscriber or advertising status.
        echo '<section class="hmtfood__membership" id="hmtfood-membership"><div class="hmtfood__membership-intro"><span>HELLO MY TÜRKİYE</span><h2>'.esc_html($en?'Turn discovery into business opportunity':'İşletmenizi keşfedilen bir markaya dönüştürün').'</h2><p>'.esc_html(($en?'Give visitors a reason to choose you: accurate details, a rich profile and a clear path to call or visit. You can start with a free listing.':($topic_label !== '' ? 'İşletmenizi Zonguldak’ta hizmet arayan ziyaretçilere tanıtın. Ücretsiz kayıttan zengin profile kadar bilgilerinizi güncel tutun ve ulaşımı kolaylaştırın.' : 'İşletmenizi Zonguldak’ta restoran arayan kişilerin karşısına çıkarın. Ücretsiz kayıttan profesyonel profile ve şeffaf sponsorlu vitrine kadar görünürlüğünüzü geliştirin. Arama, harita ve web bağlantılarıyla müşterilerin size ulaşmasını kolaylaştırın.'))).'</p><p class="hmtfood__membership-trust">'.esc_html($en?'Paid promotion is separate from the independent Hello My editorial selection. Visibility does not guarantee clicks, bookings or customers.':'Ücretli reklam ile bağımsız Hello My editör seçkisi ayrı sistemlerdir. Tanıtım, tıklama veya müşteri garantisi değildir.').'</p></div><div class="hmtfood__membership-steps">';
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
        if(!self::test_site() || $city!=='zonguldak' || $topic!=='restaurants' || !in_array($lang,array('tr','en'),true)){return false;}
        $en=$lang==='en'; $records=self::records();if(!$records){return false;}
        $contact=home_url($en?'/en/contact-us/':'/iletisim/');
        $districts=array('Merkez','Karadeniz Ereğli','Çaycuma','Devrek','Kozlu','Kilimli','Alaplı','Gökçebey');
        wp_enqueue_script('hmt-zonguldak-food',plugins_url('assets/zonguldak-food.js',dirname(__DIR__).'/hmt-integrated-pilot.php'),array(),'1.0.2',true);
        echo '<section class="hmtfood" id="hmtip-topic-guide" aria-label="'.esc_attr($en?'Zonguldak dining discovery':'Zonguldak lezzet keşfi').'">';
        echo '<div class="hmtfood__intro"><span>'.esc_html($en?'LOCAL FOOD & DRINK':'KARADENİZ LEZZETLERİ').'</span><h2>'.esc_html($en?'Zonguldak restaurant and food guide':'Zonguldak Lezzet Durakları').'</h2><p>'.esc_html($en?'Discover restaurants by district and cuisine, then call or get directions.':'İlçe ve lezzet türüne göre gerçek restoran kayıtlarını keşfet; tek dokunuşla ara veya yol tarifi al.').'</p><div class="hmtfood__stats"><b>'.count($records).'</b> '.esc_html($en?'restaurant listings':'restoran kaydı').' <span>·</span> <b>8</b> '.esc_html($en?'districts':'ilçe').'</div><div class="hmtfood__intro-actions"><a href="#hmtfood-list">'.esc_html($en?'Explore restaurants':'Restoranları keşfet').'</a><a href="#hmtfood-membership">'.esc_html($en?'Promote your business':'İşletmeni öne çıkar').'</a></div></div>';
        echo '<nav class="hmtfood__filter" aria-label="'.esc_attr($en?'Filter businesses':'İşletmeleri filtrele').'">';
        echo '<div class="hmtfood__filter-row"><strong>'.esc_html($en?'By district':'İlçeye göre keşfet').'</strong><div class="hmtfood__pills" data-group="district"><button type="button" class="is-active" data-filter="all" aria-pressed="true">'.esc_html($en?'All':'Tümü').'</button>';
        foreach($districts as $d){echo '<button type="button" data-filter="'.esc_attr(self::slug($d)).'" aria-pressed="false">'.esc_html($d).'</button>';}
        echo '</div></div><div class="hmtfood__filter-row"><strong>'.esc_html($en?'By cuisine':'Lezzet kategorileri').'</strong><div class="hmtfood__pills" data-group="food"><button type="button" class="is-active" data-filter="all" aria-pressed="true">'.esc_html($en?'All':'Tümü').'</button>';
        $categories=array('fish'=>array('Balık & Deniz','Fish & Seafood'),'grill'=>array('Izgara & Köfte','Grill & Köfte'),'pide'=>array('Pide & Lahmacun','Pide'),'breakfast'=>array('Kahvaltı','Breakfast'),'home'=>array('Ev Yemekleri','Home cooking'),'cafe'=>array('Kafe','Cafés'),'terrace'=>array('Diğer','Other'));
        foreach($categories as $key=>$text){echo '<button type="button" data-filter="'.esc_attr($key).'" aria-pressed="false">'.esc_html($text[$en?1:0]).'</button>';}
        echo '</div></div></nav>';
        echo '<section class="hmtfood__featured"><div class="hmtfood__section-head"><h2>'.esc_html($en?'Discover featured placements':'Zonguldak’ta Öne Çıkan Lezzet Alanları').'</h2><span>'.esc_html($en?'Directory · editorial pick · HMT-supported feature':'Temel rehber · HMT seçkisi · HMT destekli vitrin').'</span></div>';
        echo '<div class="hmtfood__featured-grid">';
        // Two real HMT-funded showcases plus the free-entry path for any business.
        self::real_showcase($records,'ZNG-001','editorial',$lang,$contact);
        self::real_showcase($records,'ZNG-014','sponsor',$lang,$contact);
        echo '<article class="hmtfood__featured-card hmtfood__featured-card--free"><img src="'.esc_url(self::picture('grill')).'" alt="'.esc_attr($en?'Food category illustration':'Yemek türünü temsil eden görsel').'" loading="lazy"><span>'.esc_html($en?'FREE DIRECTORY ENTRY':'ÜCRETSİZ REHBER KAYDI').'</span><div><h3>'.esc_html($en?'Let customers find your business':'İşletmeniz keşfedilsin').'</h3><p>'.esc_html($en?'Business name, district, category, call and map links':'İşletme adı, ilçe, kategori, arama ve harita erişimi').'</p><a class="hmtfood__featured-link" href="'.esc_url($contact).'">'.esc_html($en?'Request free entry':'Ücretsiz kayıt iste').' →</a></div></article>';
        echo '</div></section>';
        // Factual, searchable editorial introduction separates the commercial showcase from listings.
        echo '<section class="hmtfood__gastronomy" aria-labelledby="hmtfood-gastronomy-heading">';
        echo '<span class="hmtfood__gastronomy-kicker">'.esc_html($en?'GASTRONOMY':'GASTRONOMİ').'</span>';
        echo '<h2 id="hmtfood-gastronomy-heading">'.esc_html($en?'What to look for in Zonguldak cuisine':'Zonguldak sofrasında ne aranır?').'</h2>';
        echo '<p>'.esc_html($en
            ? 'Start exploring the local cuisine with uğmaç soup and malay. Uğmaç is a flour-based soup, while malay is a traditional cornmeal dish. These are not offered by every restaurant, so ask home-style eateries what is being cooked that day.'
            : 'Yöre mutfağını tanımaya uğmaç çorbası ve malayla başlayabilirsiniz. Uğmaç, unla yapılan bir çorba. Malay ise mısır unu kullanılan geleneksel yemeklerden. Her restoranda bulunmadıkları için özellikle ev yemekleri yapan lokantalara o gün ne piştiğini sormak iyi bir başlangıç.').'</p>';
        echo '<p>'.esc_html($en
            ? 'If you plan to eat near the coast, choose somewhere close to the area you will visit that day in central Zonguldak, Ereğli or Filyos. Around Devrek and Çaycuma, a stop in the district centre can combine lunch with local shopping.'
            : 'Kıyıda yemek planlıyorsanız merkez, Ereğli ve Filyos’ta o gün gezeceğiniz bölgeye yakın bir yer seçin. Devrek ve Çaycuma tarafında ilçe çarşısına uğramak, öğle yemeğini yerel alışverişle birleştirmek için daha rahat bir seçenek.').'</p>';
        echo '</section>';
        echo '<section class="hmtfood__list" id="hmtfood-list"><div class="hmtfood__section-head"><h2>'.esc_html($en?'Zonguldak restaurant directory':'Zonguldak’ın Lezzet Durakları').'</h2><span class="hmtfood__result-count" aria-live="polite">'.count($records).' '.esc_html($en?'listings':'işletme').'</span></div><div class="hmtfood__grid">';
        foreach($records as $record){self::card($record,$lang);}
        echo '</div><p class="hmtfood__photo-note">'.esc_html($en?'Dining images illustrate categories, not particular businesses. Please confirm details before visiting.':'Yemek fotoğrafları işletmelere ait değildir; lezzet kategorilerini temsil eder. Gitmeden önce bilgileri teyit ediniz.').'</p><p class="hmtfood__empty" hidden>'.esc_html($en?'No businesses match the selected filters.':'Bu filtrelere uygun işletme bulunamadı.').'</p></section>';
        // One unified membership component for all eligible business guides.
        self::membership($lang, $contact);
        // A distinct second showcase before the district explorer. These are placement
        // opportunities, NOT claims that any named business already purchased a plan.
        echo '<section class="hmtfood__secondary-showcase" aria-labelledby="hmtfood-secondary-heading">';
        echo '<div class="hmtfood__section-head"><h2 id="hmtfood-secondary-heading">'.esc_html($en?'Grow your business with Hello My':'İşletmenizi Hello My ile öne çıkarın').'</h2><span>'.esc_html($en?'Three different ways to be noticed':'Üç farklı görünürlük seçeneği').'</span></div>';
        echo '<div class="hmtfood__featured-grid">';
        // Bottom showcase offers different businesses from the upper 001/014 pair.
        self::real_showcase($records,'ZNG-003','editorial',$lang,$contact);
        self::real_showcase($records,'ZNG-005','sponsor',$lang,$contact);
        self::real_showcase($records,'ZNG-004','monthly',$lang,$contact);
        echo '</div></section>';
        // A distinct second showcase before the district explorer. These are placement
        // opportunities, NOT claims that any named business already purchased a plan.
        echo '<section class="hmtfood__districts"><h2>'.esc_html($en?'Taste discovery across eight districts':'8 İlçede Lezzet Keşfi').'</h2><p>'.esc_html($en?'Choose a district above to filter all restaurant cards, without creating separate district pages.':'Yukarıdaki ilçe düğmelerinden seçim yaparak restoran kartlarını filtreleyebilirsin; ayrı ilçe sayfası açılmıyor.').'</p><div class="hmtfood__district-grid">';
        foreach($districts as $d){$count=0;foreach($records as $r){if(self::slug($r['district']??'')===self::slug($d)){$count++;}} echo '<button type="button" data-district-select="'.esc_attr(self::slug($d)).'">'.esc_html($d).'<small>'.(int)$count.' '.esc_html($en?'listings':'işletme').'</small></button>';}
        echo '</div></section>';
        echo '<section class="hmtfood__tastes"><h2>'.esc_html($en?'What to eat in Zonguldak':'Zonguldak’ta Ne Yenir?').'</h2><div class="hmtfood__taste-grid">';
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
