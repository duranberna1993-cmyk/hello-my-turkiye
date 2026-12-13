<?php
/**
 * HMT Zonguldak listing visibility policy, shared by restaurant and other directory guides.
 * Standard research entries are NOT automatically signed-up members or advertisers.
 * Full contact data is retained in the internal catalog but omitted from standard card HTML.
 */
if (!defined('ABSPATH')) { exit; }
final class HMT_Zonguldak_Listing_Tier_300 {
    /**
     * Approved commercial models. The keys are the single source used by the
     * listing renderer and by HMT_Central_Banner_Pilot::visual_type().
     */
    const MODEL_SPONSOR = 'sponsor';
    const MODEL_MONTHLY = 'monthly';
    const MODEL_HMT = 'hmt_recommends';
    const MODEL_VERIFIED = 'verified';
    const MODEL_BASIC = 'basic';
    const MODEL_GIFT = 'publisher_gift';
    /** Normal-card priority fixed by the owner on 6 December 2026. */
    const PRIORITY = array(self::MODEL_SPONSOR, self::MODEL_MONTHLY, self::MODEL_HMT, self::MODEL_VERIFIED, self::MODEL_BASIC);

    public static function model_meta($model, $topic = '', $lang = 'tr') {
        $en = $lang === 'en';
        $regulated = in_array($topic, array('medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'), true);
        $meta = array(
            self::MODEL_SPONSOR => array('accent'=>'#275B46','line'=>'#b7cbbb','banner'=>'sponsor',
                'label'=>$en ? 'SPONSORED PROMOTION' : 'SPONSORLU TANITIM','banner_label'=>$en ? 'SPONSORED PROMOTION' : 'SPONSORLU TANITIM'),
            self::MODEL_MONTHLY => array('accent'=>'#937022','line'=>'#dbc79b','banner'=>'monthly',
                'label'=>$en ? 'MONTHLY MEMBERSHIP BENEFITS' : 'AYLIK ÜYELİK AVANTAJLARI','banner_label'=>$en ? 'MONTHLY SPONSOR' : 'AYLIK SPONSOR'),
            self::MODEL_HMT => array('accent'=>'#A3263A','line'=>'#d8b5b7','banner'=>'curated',
                'label'=>$regulated
                    ? ($en ? 'ENHANCED PROFILE' : 'GELİŞMİŞ PROFİL')
                    : ($en ? 'HELLO MY RECOMMENDS' : 'HELLO MY ÖNERİYOR'),
                'banner_label'=>$regulated
                    ? ($en ? 'ENHANCED PROFILE' : 'GELİŞMİŞ PROFİL')
                    : ($en ? 'HELLO MY RECOMMENDS' : 'HELLO MY ÖNERİYOR')),
            self::MODEL_VERIFIED => array('accent'=>'#38282a','line'=>'#d9c6ae','banner'=>'',
                'label'=>$en ? 'VERIFIED BUSINESS' : 'DOĞRULANMIŞ İŞLETME','banner_label'=>''),
            self::MODEL_BASIC => array('accent'=>'#6e5b57','line'=>'#d9c6ae','banner'=>'',
                'label'=>$en ? 'BASIC DIRECTORY ENTRY' : 'TEMEL REHBER KAYDI','banner_label'=>''),
            self::MODEL_GIFT => array('accent'=>'#5b4a3a','line'=>'#d9c6ae','banner'=>'',
                'label'=>$en ? 'HMT PUBLISHER GIFT' : 'HMT YAYINCI HEDİYESİ','banner_label'=>''),
        );
        return $meta[$model] ?? $meta[self::MODEL_BASIC];
    }

    private static function bool_value($value) {
        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'yes';
    }
    private static function post_id(array $row) {
        foreach (array('directorist_id','post_id','wp_id','listing_id') as $key) {
            if (!empty($row[$key])) { return absint($row[$key]); }
        }
        if (!empty($row['id']) && is_numeric($row['id'])) { return absint($row['id']); }
        return 0;
    }
    private static function flag(array $row, $key, $fallback) {
        return array_key_exists($key, $row) ? self::bool_value($row[$key]) : $fallback;
    }
    private static $meta_cache = array();
    private static $resolved = array();
    private static $resolve_identity_keys = array('directorist_id','post_id','wp_id','listing_id','id');
    /** Existing Directorist meta for one listing, read once per request. */
    private static function meta(int $id): array {
        if ($id < 1) {
            return array('claimed'=>false,'premium'=>false,'advertiser'=>false,'ad_contract'=>false,
                'approved'=>false,'editorial_verified'=>false,'editorial_suspended'=>false,
                'start'=>'','campaign_start'=>'','end'=>'','campaign_end'=>'','premium_expiry'=>'');
        }
        if (!isset(self::$meta_cache[$id])) {
            $read = static function($key) use ($id) { return (string) get_post_meta($id, $key, true); };
            self::$meta_cache[$id] = array(
                'claimed' => absint($read('_hmt_claim_verified_user_id')) > 0,
                'premium' => self::bool_value($read('_hmt_premium_plan_active')),
                'advertiser' => self::bool_value($read('_hmt_advertiser')),
                'ad_contract' => self::bool_value($read('_hmt_ad_contract_verified')),
                'approved' => self::bool_value($read('_hmt_editorial_approved')),
                'editorial_verified' => self::bool_value($read('_hmt_editorial_approval_verified')),
                'editorial_suspended' => self::bool_value($read('_hmt_editorial_suspended')),
                'start' => $read('_hmt_ad_start'),
                'campaign_start' => $read('_hmt_campaign_start'),
                'end' => $read('_hmt_ad_end'),
                'campaign_end' => $read('_hmt_campaign_end'),
                'premium_expiry' => $read('_hmt_premium_plan_expiry'),
            );
        }
        return self::$meta_cache[$id];
    }
    /** Clear request-level caches after a write in the same request. */
    public static function flush_cache(): void {
        self::$meta_cache = array();
        self::$resolved = array();
    }
    private static function date_active($start, $end) {
        if (!is_string($start) || !is_string($end) || $start === '' || $end === '') { return true; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)) { return false; }
        $today = function_exists('current_time') ? current_time('Y-m-d') : date('Y-m-d');
        return $start <= $today && $today <= $end;
    }
    /**
     * Raw flags for one listing. Existing Directorist post meta is authoritative;
     * a caller may pass the same values in the array (normal directory rows do).
     */
    public static function flags(array $row) {
        $id = self::post_id($row);
        $m = self::meta($id);
        $start = (string)($row['start'] ?? ($m['start'] ?: $m['campaign_start']));
        $end = (string)($row['end'] ?? ($m['end'] ?: $m['campaign_end'] ?: $m['premium_expiry']));
        if (function_exists('apply_filters')) {
            $window = apply_filters('hmt_business_campaign_window', array($start,$end), $id, $row);
            if (is_array($window) && count($window) === 2) { list($start,$end) = array_map('strval',$window); }
        }
        return array(
            'post_id' => $id,
            'claimed' => array_key_exists('ownership_verified',$row)
                ? self::bool_value($row['ownership_verified'])
                : $m['claimed'],
            'premium' => self::flag($row,'premium_plan_active',$m['premium']),
            'advertiser' => self::flag($row,'advertiser',$m['advertiser']),
            'ad_contract' => self::flag($row,'ad_contract_verified',$m['ad_contract']),
            'approved' => self::flag($row,'approved',$m['approved']),
            'editorial_verified' => self::flag($row,'editorial_approval_verified',$m['editorial_verified']),
            'editorial_suspended' => array_key_exists('editorial_suspended',$row)
                ? self::bool_value($row['editorial_suspended'])
                : $m['editorial_suspended'],
            'start' => $start,
            'end' => $end,
        );
    }
    /** Legacy publisher gift map. It grants presentation rights only. */
    public static function legacy_grant($id, $topic) {
        $id = strtoupper((string)$id);
        $map = array(
            'restaurants' => array('ZNG-001'=>'editorial','ZNG-014'=>'publisher_funded_promotion','ZNG-003'=>'editorial','ZNG-005'=>'publisher_funded_promotion','ZNG-004'=>'publisher_granted_enhanced'),
            'accommodation' => array('ZNG-021'=>'editorial','ZNG-022'=>'publisher_funded_promotion','ZNG-023'=>'publisher_granted_enhanced','ZNG-024'=>'editorial','ZNG-025'=>'publisher_funded_promotion'),
            'medical' => array('ZNG-041'=>'publisher_granted_enhanced','ZNG-042'=>'publisher_funded_promotion','ZNG-043'=>'publisher_granted_enhanced','ZNG-044'=>'publisher_funded_promotion','ZNG-045'=>'publisher_granted_enhanced'),
            'pharmacies' => array('ZNG-047'=>'publisher_granted_enhanced','ZNG-048'=>'publisher_funded_promotion','ZNG-049'=>'publisher_granted_enhanced'),
            'private_clinics' => array('ZNG-050'=>'publisher_granted_enhanced','ZNG-051'=>'publisher_funded_promotion','ZNG-052'=>'publisher_granted_enhanced'),
            'dentistry' => array('ZNG-053'=>'publisher_granted_enhanced','ZNG-054'=>'publisher_funded_promotion','ZNG-055'=>'publisher_granted_enhanced'),
            'psychology' => array('ZNG-056'=>'publisher_granted_enhanced','ZNG-057'=>'publisher_funded_promotion','ZNG-058'=>'publisher_granted_enhanced'),
            'opticians' => array('ZNG-059'=>'publisher_granted_enhanced','ZNG-060'=>'publisher_funded_promotion','ZNG-061'=>'publisher_granted_enhanced'),
            'hearing_aids' => array('ZNG-062'=>'publisher_granted_enhanced','ZNG-063'=>'publisher_funded_promotion','ZNG-064'=>'publisher_granted_enhanced'),
            'transport' => array('ZNG-065'=>'editorial','ZNG-066'=>'publisher_funded_promotion','ZNG-067'=>'publisher_granted_enhanced'),
            'shopping' => array('ZNG-068'=>'editorial','ZNG-069'=>'publisher_funded_promotion','ZNG-070'=>'publisher_granted_enhanced'),
            'economy' => array('ZNG-071'=>'editorial','ZNG-072'=>'publisher_funded_promotion','ZNG-073'=>'publisher_granted_enhanced'),
        );
        return isset($map[$topic][$id]) ? $map[$topic][$id] : '';
    }
    /**
     * The single status resolver. It never deletes a flag: all active rights are
     * returned in $statuses while $model is the approved normal-card priority.
     */
    public static function resolve(array $row, $topic = '', $lang = 'tr') {
        $id = self::post_id($row);
        $cacheable = $id > 0;
        if ($cacheable) {
            foreach (array_keys($row) as $key) {
                if (!in_array($key, self::$resolve_identity_keys, true)) { $cacheable = false; break; }
            }
        }
        // The campaign window filter is request state, not listing state: never
        // serve a cached status when a filter can change between calls.
        if ($cacheable && function_exists('has_filter') && has_filter('hmt_business_campaign_window')) {
            $cacheable = false;
        }
        $cache_key = $id . '|' . $topic . '|' . $lang . '|' . (string) ($row['id'] ?? '');
        if ($cacheable && isset(self::$resolved[$cache_key])) { return self::$resolved[$cache_key]; }
        $f = self::flags($row);
        $paid_active = $f['advertiser'] && $f['ad_contract'] && self::date_active($f['start'],$f['end']);
        $monthly_active = $f['premium'] && $f['claimed'];
        $hmt_flag = $f['approved'] && $f['editorial_verified'];
        // A paid business can never use the HELLO MY ÖNERİYOR area. If it already
        // had editorial approval, that right is suspended and is not restored
        // automatically when the paid service ends.
        $hmt_active = $hmt_flag && !$paid_active && !$monthly_active && !$f['editorial_suspended'];
        $statuses = array();
        if ($paid_active) { $statuses[] = self::MODEL_SPONSOR; }
        if ($monthly_active) { $statuses[] = self::MODEL_MONTHLY; }
        if ($hmt_active) { $statuses[] = self::MODEL_HMT; }
        if ($f['claimed'] && !$statuses) { $statuses[] = self::MODEL_VERIFIED; }
        if (!$statuses) { $statuses[] = self::MODEL_BASIC; }
        $model = self::MODEL_BASIC;
        foreach (self::PRIORITY as $candidate) { if (in_array($candidate,$statuses,true)) { $model = $candidate; break; } }
        $gift = self::legacy_grant($row['id'] ?? '', $topic);
        $gift_only = $gift !== '' && !$paid_active && !$monthly_active && !$hmt_active;
        if ($gift_only) { $model = self::MODEL_GIFT; $statuses[] = self::MODEL_GIFT; }
        $meta = self::model_meta($model,$topic,$lang);
        $enhanced = in_array($model,array(self::MODEL_SPONSOR,self::MODEL_MONTHLY,self::MODEL_HMT),true);
        $gift_profile = $gift_only || ($gift !== '' && !$paid_active && !$monthly_active && !$hmt_active);
        $result = array(
            'model' => $model,
            'statuses' => array_values(array_unique($statuses)),
            'label' => $meta['label'],
            'banner_label' => $meta['banner_label'],
            'accent' => $meta['accent'],
            'line' => $meta['line'],
            'banner' => $meta['banner'],
            'banners' => array_values(array_filter(array(
                $paid_active ? 'sponsor' : '',
                $monthly_active ? 'monthly' : '',
                $hmt_active ? 'curated' : '',
            ))),
            'flags' => $f,
            'gift' => $gift,
            'gift_profile' => $gift_profile,
            'hmt_flag' => $hmt_flag,
            'hmt_active' => $hmt_active,
            'hmt_suspended' => $hmt_flag && !$hmt_active,
            'photo_limit' => $model === self::MODEL_BASIC ? 0 : ($model === self::MODEL_VERIFIED ? 1 : -1),
            'show_photo' => $model !== self::MODEL_BASIC,
            'show_actions' => in_array($model,array(self::MODEL_VERIFIED,self::MODEL_MONTHLY,self::MODEL_SPONSOR,self::MODEL_HMT),true) || $gift_profile,
            'show_enhanced' => $enhanced,
            'show_detail' => $enhanced || $gift_profile,
            'show_claim' => !$f['claimed'],
        );
        return $cacheable ? (self::$resolved[$cache_key] = $result) : $result;
    }
    public static function status_for_listing($post_id, $topic = '', $lang = 'tr') {
        $post_id = absint($post_id);
        if (!$post_id) { return self::resolve(array(), $topic, $lang); }
        $row = array('directorist_id'=>$post_id);
        $post = get_post($post_id);
        if ($post) { $row['id'] = $post->post_name; $row['title'] = get_the_title($post_id); }
        return self::resolve($row, $topic, $lang);
    }
    public static function photo_limit($row, $topic = '') {
        $status = self::resolve(is_array($row) ? $row : array(), $topic);
        return (int)$status['photo_limit'];
    }

    private static function neutral_placeholder_url() {
        return plugins_url('assets/hmt-neutral-card.svg', dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }
    public static function photo_for($id,$topic,$city='zonguldak') {
        if ($city !== 'zonguldak') {
            $u = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $topic) : '';
            if ($u !== '') { return $u; }
            $h = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, 'home') : '';
            if ($h !== '') { return $h; }
            $prov = class_exists('HMT_Registry') ? HMT_Registry::province($city) : null;
            $cover = is_array($prov) ? (string) ($prov['cover'] ?? '') : '';
            if ($cover !== '' && preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover) && is_readable(WP_CONTENT_DIR . '/' . $cover)) {
                return content_url($cover);
            }
            return self::neutral_placeholder_url();
        }
        $id = strtolower(sanitize_html_class((string)$id));
        if (preg_match('/^zng-[0-9]{3}$/', $id)
            && is_file(dirname(__DIR__) . '/assets/zonguldak-business-art/' . $id . '.webp')) {
            return plugins_url('assets/zonguldak-business-art/' . $id . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
        }
        return plugins_url('assets/zonguldak-hmt-original/' . sanitize_file_name((string)$topic) . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }
    private static function map_url($name,$district,$city='zonguldak') {
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)['tr'] ?? ucfirst($city)) : ucfirst($city));
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ', ' . $district . ', ' . $city_name . ', Türkiye');
    }
    public static function localized_text($value,$group) {
        $labels=array(
            'en-districts'=>array(
                'Merkez'=>'Central district','Bartın Merkez'=>'Bartın Central district','Karadeniz Ereğli'=>'Karadeniz Ereğli','Ereğli'=>'Karadeniz Ereğli',
                'Çaycuma'=>'Çaycuma','Alaplı'=>'Alaplı','Devrek'=>'Devrek','Gökçebey'=>'Gökçebey',
                'Kilimli'=>'Kilimli','Kozlu'=>'Kozlu','Amasra'=>'Amasra','Ulus'=>'Ulus','Kurucaşile'=>'Kurucaşile',
            ),
            'en-categories'=>array(
                'Lokantalar / Ev Yemekleri'=>'Restaurants / Home cooking','Pide & Lahmacun'=>'Pide & Lahmacun',
                'Kafe & Kahvaltı'=>'Cafés & Breakfast','Döner / Köfte / Kokoreç / Çiğ Köfte'=>'Döner / Köfte / Kokoreç / Çiğ Köfte',
                'Köfte & Izgara'=>'Köfte & Grill','Kebap & Izgara'=>'Kebab & Grill',
                'Döner & Dürüm'=>'Döner & Wraps','Tatlı & Pastane'=>'Desserts & Bakeries',
                'Otel'=>'Hotel','Otel / spa'=>'Hotel / spa','Pansiyon'=>'Guesthouse','Bungalov'=>'Bungalow',
                'Bungalov / pansiyon'=>'Bungalow / guesthouse','Apart otel'=>'Apart hotel','Kamp / karavan'=>'Camping / caravan',
                'Baston / el sanatları'=>'Walking sticks / handicrafts','Yöresel ürünler'=>'Local products','Alışveriş'=>'Shopping','Hediyelik eşya'=>'Gift shop','El sanatları'=>'Handicrafts','Tekne imalatı'=>'Boat building','Kitabevi & kırtasiye'=>'Bookshop & stationery','Giyim'=>'Clothing',
                'Araç kiralama'=>'Car rental','Taksi'=>'Taxi','Tur / transfer'=>'Tour / transfer','Seyahat acentası'=>'Travel agency',
                'Demir çelik üretimi'=>'Iron and steel production','Çelik üretimi'=>'Steel production',
                'Seramik / vitrifiye'=>'Ceramics / vitreous china',
            ),
        );
        $value=(string)$value;
        return isset($labels[$group][$value])?$labels[$group][$value]:$value;
    }
    public static function render_card($row,$topic,$lang,$food_filter='',$city='zonguldak') {
        $en=$lang==='en';
        $name=sanitize_text_field((string)($row['title']??''));
        $district=sanitize_text_field((string)($row['district']??''));
        $category=sanitize_text_field((string)($row['category']??''));
        $id=sanitize_html_class((string)($row['id']??''));
        if ($name==='' || $id==='') { return; }
        $status=self::resolve(is_array($row)?$row:array(),$topic,$lang);
        $district_display=($district==='Ereğli'?'Karadeniz Ereğli':$district);
        $district_filter=sanitize_title($district_display);
        $category_filter=$food_filter!==''?$food_filter:sanitize_title($category);
        $localize_catalog=$en && (in_array($topic,array('accommodation','shopping','transport','economy'),true) || ($topic==='restaurants' && $city!=='zonguldak'));
        $shared_health = $city !== 'zonguldak' && class_exists('HMT_IP_Health_Guide')
            && in_array($topic, HMT_IP_Health_Guide::SHARED_TOPICS, true);
        $district_label = ($localize_catalog || ($shared_health && $en))
            ? self::localized_text($district_display, 'en-districts') : $district_display;
        $category_label = $shared_health && is_string($row['category_label'] ?? null)
            ? $row['category_label'] : ($localize_catalog ? self::localized_text($category, 'en-categories') : $category);
        $phone=preg_replace('/[^0-9+]/','',(string)($row['phone']??''));
        if (strlen($phone)<7 || strlen($phone)>16) { $phone=''; }
        $map=self::map_url($name,$district_display,$city);
        $photo = self::photo_for($id, $topic, $city);
        $fallback = $city === 'zonguldak'
            ? plugins_url('assets/zonguldak-hmt-original/' . sanitize_file_name((string)$topic) . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php')
            : (class_exists('HMT_Registry') && HMT_Registry::card_url($city, 'home') !== '' ? HMT_Registry::card_url($city, 'home') : self::neutral_placeholder_url());
        $address=sanitize_text_field((string)($row['address']??''));
        $web=esc_url((string)($row['url']??''),array('https'));
        if (!preg_match('~^https://~i',$web)) { $web=''; }
        $description=!empty($row['description'])?sanitize_text_field((string)$row['description']):'';
        $post_id=(int)($status['flags']['post_id'] ?? 0);
        $detail=$post_id?get_permalink($post_id):'';
        $claim_base=$localize_catalog?($en?get_permalink(1535):get_permalink(1202)):home_url($en?'/en/contact-us/':'/iletisim/');
        $listing_id = isset($row['listing_id']) ? (int) $row['listing_id'] : 0;
        if ($listing_id > 0 && class_exists('HMT_Isletme_Sahiplenme') && method_exists('HMT_Isletme_Sahiplenme', 'page_url')) {
            $claim = HMT_Isletme_Sahiplenme::page_url($listing_id, $lang);
        } else {
            $claim_name = $shared_health ? rawurlencode($name) : $name;
            $claim = add_query_arg(array('hmt_basvuru'=>'isletme-sahiplenme','hmt_isletme'=>$claim_name),$claim_base);
        }
        $type=($status['show_enhanced']||$status['gift_profile'])?'enhanced':($status['model']===self::MODEL_VERIFIED?'verified':'basic');
        $tone=$status['model'];
        ?>
        <article class="hmtfood__card hmtfood__card--<?php echo esc_attr($type); ?> hmtfood__card--tone-<?php echo esc_attr($tone); ?>" id="hmt-zng-<?php echo esc_attr($id); ?>" data-hmt-status="<?php echo esc_attr($status['model']); ?>" data-hmt-statuses="<?php echo esc_attr(implode(' ',$status['statuses'])); ?>" data-district="<?php echo esc_attr($district_filter); ?>" data-food="<?php echo esc_attr($category_filter); ?>">
          <?php if ($status['show_photo']) : ?>
          <div class="hmtfood__card-media">
            <img src="<?php echo esc_url($photo); ?>" data-fallback="<?php echo esc_url($fallback); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr($en?'Category illustration, not a photo of the business':'İşletmeye ait olmayan kategori görseli'); ?>">
            <?php if ($status['model']===self::MODEL_SPONSOR && $status['gift']==='') : ?><span class="hmtfood__ribbon hmtfood__ribbon--paid"><?php echo esc_html($en?'Advertisement':'Reklam'); ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="hmtfood__card-body">
            <span class="hmtfood__listing-label hmtfood__listing-label--<?php echo esc_attr($status['model']); ?><?php echo $status['gift']!==''?' hmtfood__listing-label--'.esc_attr(sanitize_html_class($status['gift'])):''; ?>"><?php echo esc_html($status['label']); ?></span>
            <h3><?php echo esc_html($name); ?></h3>
            <p class="hmtfood__meta"><?php echo esc_html($district_label . ' · ' . $category_label); ?></p>
            <?php if ($status['show_enhanced'] || $status['gift_profile']) : ?>
              <?php if ($address!=='') : ?><p class="hmtfood__address"><?php echo esc_html($address); ?></p><?php endif; ?>
              <?php if ($phone!=='') : ?><p class="hmtfood__phone"><?php echo esc_html($phone); ?></p><?php endif; ?>
              <?php if ($description!=='') : ?><p class="hmtfood__description"><?php echo esc_html($description); ?></p><?php endif; ?>
              <?php if ($web!=='') : ?><p class="hmtfood__web"><a href="<?php echo esc_url($web); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($en?'Visit website':'Web sitesi'); ?> ↗</a></p><?php endif; ?>
            <?php endif; ?>
            <div class="hmtfood__actions">
              <?php if ($status['show_actions'] && $phone!=='') : ?><a class="hmtfood__action--primary" href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($en?'Call':'Ara'); ?></a><?php endif; ?>
              <?php if ($status['show_actions']) : ?><a class="hmtfood__action--map" href="<?php echo esc_url($map); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($en?'Open map':'Haritada Gör'); ?></a><?php endif; ?>
              <?php if ($status['show_detail'] && $detail!=='') : ?><a class="hmtfood__action--detail" href="<?php echo esc_url($detail); ?>"><?php echo esc_html($en?'Explore Business':'İşletmeyi Keşfet'); ?></a><?php endif; ?>
            </div>
            <?php if ($status['model']===self::MODEL_BASIC) : ?>
              <p class="hmtfood__upgrade-hint"><?php echo esc_html($en?'Basic directory entry. The owner can claim this listing to update profile details.':'Temel rehber kaydı. İşletme sahibi profilini sahiplenerek bilgilerini güncelleyebilir.'); ?></p>
            <?php endif; ?>
            <?php if ($status['show_claim']) : ?><a class="hmtfood__claim" href="<?php echo esc_url($claim); ?>"><?php echo esc_html($en?'Request business ownership':'İşletmemi sahiplen'); ?> →</a><?php endif; ?>
          </div>
        </article>
        <?php
    }
}
