<?php
/**
 * HMT Zonguldak topic layout extension.
 * One card component for catalogued businesses, two separated contextual ad
 * opportunities for guides without directory records. No invented sponsorship.
 * Scoped to the Softaculous hmt-test WordPress installation.
 */
if (!defined('ABSPATH')) { exit; }
final class HMT_Zonguldak_Topic_Commerce_290 {
    private static function enabled($city, $lang, $topic) {
        $staging = in_array($topic, array('holiday_planner', 'hospital', 'hospitals'), true)
            ? trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/') === 'hmt-test'
            : (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null);
        $is_shared = $city !== 'zonguldak' && class_exists('HMT_Registry') && HMT_Registry::capability($city, 'renderer');
        return ($city === 'zonguldak' || $is_shared || (bool) apply_filters('hmt_integrated_renderer_selected', false, $city, $lang, class_exists('HMT_Registry') ? HMT_Registry::province($city) : array(), $topic))
            && in_array($lang, array('tr','en'), true)
            && $staging;
    }
    private static function shared_health($city, $topic) {
        return class_exists('HMT_IP_Health_Guide') && class_exists('HMT_Registry')
            && in_array($topic, HMT_IP_Health_Guide::SHARED_TOPICS, true)
            && HMT_Registry::capability($city, 'renderer');
    }
    private static function entries($topic, $city = 'zonguldak') {
        if ($city!=='zonguldak' && in_array($topic,array('accommodation','shopping'),true)) return class_exists('HMT_Directorist_Topic_Bridge_100') ? HMT_Directorist_Topic_Bridge_100::shared_business_rows($city,$topic) : array();
        $shared_health = self::shared_health($city, $topic);
        if ($shared_health && class_exists('HMT_Directorist_Topic_Bridge_100')) {
            $primary = HMT_Directorist_Topic_Bridge_100::shared_business_rows($city, $topic);
            if ($primary) {
                return $primary;
            }
        }
        $file = $city === 'zonguldak'
            ? __DIR__ . '/zonguldak-73-candidates.json'
            : dirname(__DIR__) . '/data/candidates/' . sanitize_file_name($city) . '.json';
        $records = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();
        if (!is_array($records)) { return array(); }
        return array_values(array_filter($records, static function ($row) use ($topic, $city, $shared_health) {
            return is_array($row) && ($row['topic'] ?? '') === $topic && !empty($row['title'])
                && ($row['verification_status'] ?? '') !== 'hold'
                && (!$shared_health || (($row['province'] ?? '') === $city
                    && in_array($row['verification_status'] ?? '', array('verified', 'partial'), true)));
        }));
    }
    public static function business_count($city, $topic, $lang) {
        if (!self::enabled($city, $lang, $topic)) { return 0; }
        if ($city !== 'zonguldak' && in_array($topic, array('accommodation', 'shopping'), true) && class_exists('HMT_Directorist_Topic_Bridge_100') && method_exists('HMT_Directorist_Topic_Bridge_100', 'shared_business_count')) {
            return HMT_Directorist_Topic_Bridge_100::shared_business_count($city, $topic);
        }
        return count(self::entries($topic, $city));
    }
    private static function text_by_topic($topic, $en, $city_name = 'Zonguldak') {
        $loc = function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : ($city_name . '’da');
        $headings = array(
            'accommodation'=>array('Konaklama','Hotels & stays','Otel, pansiyon, bungalov ve kamp seçeneklerini ilçelerine göre karşılaştırın. Konum ve iletişim bilgilerini rezervasyon öncesinde kontrol edin.','Compare hotels, guesthouses, bungalows and campsites by district. Confirm contact details before booking.'),
            'medical'=>array('Medikal','Medical suppliers','Medikal malzeme işletmelerini ilçeye ve hizmet alanına göre inceleyin. Ürün ve stok bilgisi için doğrudan işletmeye başvurun.','Browse medical equipment suppliers by area. Contact each business for product availability.'),
            'pharmacies'=>array('Eczaneler','Pharmacies','Eczane adreslerini ve telefonlarını inceleyin. Nöbetçi eczane bilgisi gün içinde değişebileceği için güncel resmî listeyi ayrıca kontrol edin.','Find pharmacy contact details. Check the official daily on-call pharmacy list separately.'),
            'private_clinics'=>array('Özel Klinikler','Private clinics','Özel sağlık kuruluşlarını ilçelere göre inceleyin; randevu, hizmet kapsamı ve güncel iletişim bilgilerini kurumdan teyit edin.','Browse private healthcare facilities and confirm appointments and services directly.'),
            'dentistry'=>array('Diş Sağlığı','Dental health','Diş sağlığı kuruluşlarının iletişim ve konum bilgilerini karşılaştırın. Tedavi ve ücret bilgilerini ilgili kurumdan öğrenin.','Find dental care providers; ask the facility about treatment and fees.'),
            'psychology'=>array('Psikoloji','Psychological services','Psikolojik danışmanlık merkezlerinin konum ve iletişim bilgilerini inceleyin. Uzmanlık ve hizmet kapsamını doğrudan doğrulayın.','Browse counselling services and verify professional qualifications and service scope.'),
            'opticians'=>array('Optikler','Opticians','Optik işletmelerini konumlarına göre bulun. Ürün seçenekleri ve çalışma saatleri için işletmeye ulaşın.','Find opticians by district; contact them for product and opening-hour details.'),
            'hearing_aids'=>array('İşitme Cihazları','Hearing aids','İşitme cihazı merkezlerinin adres ve iletişim bilgilerine ulaşın; hizmet ayrıntıları için merkezle görüşün.','Find hearing-aid providers and contact them for service details.'),
            'transport'=>array('Ulaşım','Transport services',$loc . ' araç kiralama, taksi ve transfer hizmetlerini ilçeye göre inceleyin. Ücretleri ve müsaitliği hizmet sağlayıcıdan teyit edin.','Explore vehicle rental, taxi and transfer services; confirm prices and availability.'),
            'shopping'=>array('Alışveriş','Shopping','Yöresel ürünler, el sanatları ve hediyelik eşya işletmelerini keşfedin. Ziyaret öncesinde konum bilgilerini kontrol edin.','Discover local products, crafts and gift shops. Confirm locations before visiting.'),
            'economy'=>array('Ekonomi & OSB','Industry & economy','Sanayi ve üretim kuruluşlarının temel profil ve iletişim bilgilerini inceleyin. Kurumsal bilgilere resmî sitelerinden ulaşın.','Explore industrial companies and follow official websites for corporate information.'),
        );
        return $headings[$topic] ?? null;
    }
    private static function image($topic) {
        return plugins_url('assets/zonguldak-hmt-original/' . $topic . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }
    private static function district($district) {
        return $district === 'Ereğli' ? 'Karadeniz Ereğli' : $district;
    }
    private static function claim_link($en, $name) {
        return add_query_arg(array('hmt_basvuru'=>'isletme-sahiplenme','hmt_isletme'=>$name), home_url($en?'/en/contact-us/':'/iletisim/'));
    }
    private static function showcase($record, $topic, $lang, $type='editorial', $city='zonguldak') {
        if (!is_array($record) || empty($record['title'])) { return; }
        $en=$lang==='en';
        $regulated=in_array($topic,array('medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'),true);
        if ($regulated && $type==='editorial') {$type='monthly';}
        $label= $type==='monthly' ? ($en?'MONTHLY PLAN BENEFITS':'AYLIK ÜYELİK AVANTAJLARI')
            : ($type==='sponsor' ? ($en?'SPONSORED PROMOTION':'SPONSORLU TANITIM')
            : ($en?'HELLO MY RECOMMENDS':'HELLO MY ÖNERİYOR'));
        $name=sanitize_text_field((string)$record['title']);
        $district=self::district(sanitize_text_field((string)($record['district']??'')));
        $category=sanitize_text_field((string)($record['category']??''));
        $localize=$en && in_array($topic,array('accommodation','shopping','transport','economy'),true);
        $district_label=$localize?HMT_Zonguldak_Listing_Tier_300::localized_text($district,'en-districts'):$district;
        $category_label=$localize?HMT_Zonguldak_Listing_Tier_300::localized_text($category,'en-categories'):$category;
        $address=sanitize_text_field((string)($record['address']??''));
        $phone=preg_replace('/[^0-9+]/','',(string)($record['phone']??''));
        $city_label = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)['tr'] ?? ucfirst($city)) : ucfirst($city));
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', '.$city_label.', Türkiye');
        $image=HMT_Zonguldak_Listing_Tier_300::photo_for((string)($record['id']??''),$topic,$city);
        $url=home_url($en?'/en/contact-us/':'/iletisim/');
        ?>
        <article class="hmtfood__featured-card hmtfood__featured-card--business hmtfood__featured-card--<?php echo esc_attr($type); ?>">
            <img src="<?php echo esc_url($image); ?>" data-fallback="<?php echo esc_url($image); ?>" loading="eager" decoding="async" alt="<?php echo esc_attr($en?'Representative category artwork':'Hizmet kategorisini temsil eden görsel'); ?>">
            <span><?php echo esc_html($label); ?></span>
            <div class="hmtfood__showcase-body">
                <h3><?php echo esc_html($name); ?></h3>
                <p class="hmtfood__showcase-meta"><?php echo esc_html($district_label.' · '.$category_label); ?></p>
                <?php if ($address!=='') : ?><p class="hmtfood__showcase-address"><?php echo esc_html($address); ?></p><?php endif; ?>
                <div class="hmtfood__showcase-actions">
                    <?php if (strlen($phone)>=7) : ?><a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($en?'Call':'Ara'); ?></a><?php endif; ?>
                    <a href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($en?'Directions':'Yol Tarifi'); ?></a>
                </div>
                <a class="hmtfood__featured-link" href="<?php echo esc_url($url); ?>"><?php echo esc_html($en?'Discover plan options':'İşletme tanıtım seçenekleri'); ?> →</a>
            </div>
        </article>
        <?php
    }
    private static function topic_image_for($city, $topic) {
        if ($city === 'zonguldak') { return self::image($topic); }
        $u = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $topic) : '';
        if ($u !== '') { return $u; }
        $h = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, 'home') : '';
        if ($h !== '') { return $h; }
        return class_exists('HMT_IP_Health_Guide') && in_array($topic, HMT_IP_Health_Guide::SHARED_TOPICS, true)
            ? '' : self::image($topic);
    }
    private static function free_showcase($topic,$lang,$city='zonguldak') {
        $en=$lang==='en';
        $contact=home_url($en?'/en/contact-us/':'/iletisim/'); ?>
        <article class="hmtfood__featured-card hmtfood__featured-card--free">
            <?php if ($image = self::topic_image_for($city, $topic)) : ?><img src="<?php echo esc_url($image); ?>" loading="eager" alt="<?php echo esc_attr($en?'Illustrative business category':'Temsili işletme kategorisi'); ?>"><?php endif; ?>
            <span><?php echo esc_html($en?'FREE DIRECTORY LISTING':'ÜCRETSİZ REHBER KAYDI'); ?></span>
            <div><h3><?php echo esc_html($en?'Let visitors discover you':'İşletmeniz keşfedilsin'); ?></h3>
            <p><?php echo esc_html($en?'Basic business card with district, category, call and map access':'İsim, ilçe, kategori, arama ve harita ile temel kayıt'); ?></p>
            <a class="hmtfood__featured-link" href="<?php echo esc_url($contact); ?>"><?php echo esc_html($en?'Request a free listing':'Ücretsiz kayıt iste'); ?> →</a></div>
        </article><?php
    }
    private static function plan_showcase($topic,$lang,$type,$city='zonguldak') {
        $en=$lang==='en';
        $contact=home_url($en?'/en/contact-us/':'/iletisim/');
        $caption=$type==='upgrade'?($en?'ENHANCED PROFILE':'GELİŞMİŞ PROFİL'):($en?'CLAIM YOUR PROFILE':'İŞLETMENİ SAHİPLEN');
        $heading=$type==='upgrade'?($en?'Show your business in more detail':'İşletmeni daha ayrıntılı tanıt'):($en?'Keep your business details up to date':'İşletme bilgilerini güncel tut');
        $explain=$type==='upgrade'?($en?'A richer profile can display contact details and your services.':'Adres, iletişim ve hizmet bilgilerini içeren kapsamlı bir profil oluştur.'):
            ($en?'Claim your basic listing to request updates and new details.':'Temel rehber kaydını sahiplenerek bilgi güncellemesi talep et.');
        ?>
        <article class="hmtfood__featured-card hmtfood__featured-card--free hmtfood__featured-card--guidance">
          <?php if ($image = self::topic_image_for($city, $topic)) : ?><img loading="lazy" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($en?'Illustrative service category':'Temsili hizmet kategorisi görseli'); ?>"><?php endif; ?>
          <span><?php echo esc_html($caption); ?></span>
          <div><h3><?php echo esc_html($heading); ?></h3><p><?php echo esc_html($explain); ?></p>
          <a class="hmtfood__featured-link" href="<?php echo esc_url($contact); ?>"><?php echo esc_html($en?'Contact Hello My':'Bilgi al'); ?> →</a></div>
        </article>
        <?php
    }
    private static function card($row, $topic, $en, $city = 'zonguldak') {
        if ($city!=='zonguldak' && (in_array($topic,array('accommodation','shopping'),true) || self::shared_health($city, $topic)) && !empty($row['listing_id'])) {
            ob_start(); HMT_Zonguldak_Listing_Tier_300::render_card($row,$topic,$en?'en':'tr','',$city); $card=(string)ob_get_clean();
            $id=(int)$row['listing_id'];
            if (function_exists('hmt_claim_link_for_listing')) {
                $claim=hmt_claim_link_for_listing($id,$en?'en':'tr');
                if (is_string($claim)&&$claim!=='') $card=preg_replace('~<a class="hmtfood__claim" href="[^"]*">.*?</a>~s',$claim,$card,1);
            }
            $detail=HMT_Directorist_Topic_Bridge_100::listing_url($id,$en?'en':'tr');
            if ($detail) $card=preg_replace_callback('~(<a class="hmtfood__action--detail" href=")[^"]*(")~',static function($m)use($detail){return $m[1].esc_url($detail).$m[2];},$card);
            echo str_replace('İşletmemi sahiplen','İşletmeni Sahiplen',$card); return;
        }
        HMT_Zonguldak_Listing_Tier_300::render_card($row, $topic, $en ? 'en' : 'tr', '', $city);
    }
    public static function render_business($city, $topic, $lang, $data = array()) {
        if (!self::enabled($city, $lang, $topic) || $topic === 'restaurants') { return false; }
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)[$lang] ?? ucfirst($city)) : ucfirst($city));
        $info = self::text_by_topic($topic, $lang === 'en', $city_name);
        if (!$info) { return false; }
        $total_count = ($city !== 'zonguldak' && in_array($topic, array('accommodation', 'shopping'), true) && class_exists('HMT_Directorist_Topic_Bridge_100') && method_exists('HMT_Directorist_Topic_Bridge_100', 'shared_business_count'))
            ? HMT_Directorist_Topic_Bridge_100::shared_business_count($city, $topic) : 0;
        $paged_mode = $total_count > 60;
        if ($paged_mode) {
            $paged_res = HMT_Directorist_Topic_Bridge_100::shared_business_page($city, $topic, '', '', 1, 24);
            $records = $paged_res['rows'];
            $total_count = (int) $paged_res['total'];
            $total_pages = (int) $paged_res['pages'];
        } else {
            $records = self::entries($topic, $city);
            $total_count = count($records);
            $paged_mode = $total_count > 60;
            $total_pages = $paged_mode ? (int) ceil($total_count / 24) : 1;
        }
        $shared_stay=$city!=='zonguldak' && in_array($topic,array('accommodation','shopping'),true);
        if (!$records && !$shared_stay) { return false; }
        $en = $lang === 'en';
        $shared_health = self::shared_health($city, $topic);
        if ($shared_health) {
            foreach ($records as &$record) {
                if (sanitize_title((string) ($record['district'] ?? '')) === $city . '-merkez') {
                    $record['district'] = 'Merkez';
                }
            }
            unset($record);
        }
        $localize_catalog=$en && ($shared_health || in_array($topic,array('accommodation','shopping','transport','economy'),true));
        $title = $info[$en?1:0];
        $summary = $info[$en?3:2];
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)[$lang] ?? ucfirst($city)) : ucfirst($city));
        $districts = $city === 'zonguldak' ? array('Merkez','Karadeniz Ereğli','Çaycuma','Alaplı','Devrek','Gökçebey','Kilimli','Kozlu') : (class_exists('HMT_Registry') ? (array)(HMT_Registry::province($city)['districts'] ?? array('Merkez')) : array('Merkez'));
        $categories = array();
        foreach ($records as $r) {
            $category = (string) ($r['category'] ?? '');
            if ($category !== '') { $categories[sanitize_title($category)] = $category; }
        }
        $regulated = in_array($topic, array('medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'), true);
        wp_enqueue_script('hmt-zonguldak-food', plugins_url('assets/zonguldak-food.js', dirname(__DIR__) . '/hmt-integrated-pilot.php'), array(), '1.0.2', true);
        $cover = self::topic_image_for($city, $topic);
        $contact = home_url($en ? '/en/contact-us/' : '/iletisim/');
        ?>
        <section class="hmtfood hmtfood--directory" id="hmtip-topic-guide" lang="<?php echo esc_attr($lang); ?>" style="--hmt-topic-cover:url('<?php echo esc_url($cover); ?>')">
            <div class="hmtfood__intro"><span><?php echo esc_html((class_exists('HMT_Registry') && method_exists('HMT_Registry', 'upper') ? HMT_Registry::upper($city_name, $lang) : strtoupper($city_name)) . ($en ? ' LOCAL GUIDE' : ' YEREL REHBER')); ?></span>
                <h2><?php echo esc_html($title . ' · ' . $city_name); ?></h2>
                <p><?php echo esc_html($summary); ?></p>
                <div class="hmtfood__stats"><b><?php echo count($records); ?></b> <?php echo esc_html($en ? 'directory entries' : 'işletme kaydı'); ?> <span>·</span> <b><?php echo count($districts); ?></b> <?php echo esc_html($en ? 'districts' : 'ilçe'); ?></div>
                <div class="hmtfood__intro-actions"><a href="#hmtfood-list"><?php echo esc_html($en ? 'Discover businesses' : 'İşletmeleri keşfet'); ?></a><a href="<?php echo esc_url($contact); ?>"><?php echo esc_html($en ? 'Contact us' : 'İşletmeni tanıt'); ?></a></div>
            </div>
            <nav class="hmtfood__filter" aria-label="<?php echo esc_attr($en ? 'Filter businesses' : 'İşletmeleri filtrele'); ?>">
                <div class="hmtfood__filter-row"><strong><?php echo esc_html($en ? 'District' : 'İlçeye göre keşfet'); ?></strong><div class="hmtfood__pills" data-group="district">
                    <button type="button" class="is-active" data-filter="all" aria-pressed="true"><?php echo esc_html($en ? 'All' : 'Tümü'); ?></button>
                    <?php foreach ($districts as $d) : $district_label=$localize_catalog?HMT_Zonguldak_Listing_Tier_300::localized_text($d,'en-districts'):$d; ?><button type="button" data-filter="<?php echo esc_attr(sanitize_title($d)); ?>" aria-pressed="false"><?php echo esc_html($district_label); ?></button><?php endforeach; ?>
                </div></div>
                <?php if (count($categories)>1) : ?><div class="hmtfood__filter-row"><strong><?php echo esc_html($en ? 'Service type' : 'Hizmet türü'); ?></strong><div class="hmtfood__pills" data-group="food">
                    <button type="button" class="is-active" data-filter="all" aria-pressed="true"><?php echo esc_html($en ? 'All' : 'Tümü'); ?></button>
                    <?php foreach ($categories as $slug=>$label) : $category_label=$shared_health && $label === $topic ? $title : ($localize_catalog?HMT_Zonguldak_Listing_Tier_300::localized_text($label,'en-categories'):$label); ?><button type="button" data-filter="<?php echo esc_attr($slug); ?>" aria-pressed="false"><?php echo esc_html($category_label); ?></button><?php endforeach; ?>
                </div></div><?php endif; ?>
            </nav>
            <section class="hmtfood__featured" aria-label="<?php echo esc_attr($en?'Featured business profiles':'Öne çıkan işletme profilleri'); ?>">
                <div class="hmtfood__section-head"><h2><?php echo esc_html($en?'Local businesses in focus':(function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name) : $city_name . '’da') . ' Öne Çıkan İşletmeler'); ?></h2>
                    <span><?php echo esc_html($en?'Editorial · HMT visibility · free entry':'HMT seçkisi · Tanıtım · Ücretsiz kayıt'); ?></span></div>
                <div class="hmtfood__featured-grid">
                    <?php if (!$shared_stay && !$shared_health) { self::showcase($records[0],$topic,$lang,$regulated?'monthly':'editorial',$city); if (count($records)>1) self::showcase($records[1],$topic,$lang,'sponsor',$city); } else { self::plan_showcase($topic,$lang,'upgrade',$city); self::plan_showcase($topic,$lang,'claim',$city); } ?>
                    <?php self::free_showcase($topic,$lang,$city); ?>
                </div>
            </section>
            <section class="hmtfood__directory-intro"><span><?php echo esc_html($en ? 'LOCAL INFORMATION' : 'YEREL REHBER'); ?></span><h2><?php echo esc_html($en ? 'How to use this directory' : 'Bu rehberden nasıl yararlanabilirsiniz?'); ?></h2><p><?php echo esc_html($summary); ?></p><p><?php echo esc_html($en ? 'Choose a district and browse business categories. Basic listings show name, district, call and map access; richer details appear only for verified enhanced profiles. Confirm details before visiting.' : 'İlçenizi seçip işletmeleri kategoriye göre inceleyin. Temel kayıtlar ad, ilçe, arama ve harita erişimi sunar; ayrıntılı bilgiler özel vitrin profillerinde yer alır. Yola çıkmadan önce bilgileri teyit edin.'); ?></p></section>
            <?php $visible_records = $paged_mode ? array_slice($records, 0, 24) : $records; ?>
            <section class="hmtfood__list" id="hmtfood-list"><div class="hmtfood__section-head"><h2><?php echo esc_html($title . ' · ' . $city_name); ?></h2><span class="hmtfood__result-count" aria-live="polite"><?php echo (int) $total_count . ' ' . esc_html($en ? 'listings' : 'işletme'); ?></span></div>
                <div class="hmtfood__grid"<?php if ($paged_mode) : ?> data-hmt-paged="1" data-hmt-city="<?php echo esc_attr($city); ?>" data-hmt-topic="<?php echo esc_attr($topic); ?>" data-hmt-lang="<?php echo esc_attr($lang); ?>" data-hmt-page="1" data-hmt-pages="<?php echo (int) $total_pages; ?>" data-hmt-endpoint="<?php echo esc_url(rest_url('hmt/v1/directory')); ?>"<?php endif; ?>><?php foreach ($visible_records as $row) {
                    if ($shared_health && ($row['category'] ?? '') === $topic) {
                        $row['category_label'] = $title;
                    }
                    self::card($row, $topic, $en, $city);
                } ?></div>
                <?php if ($paged_mode) : ?><div class="hmtfood__pager" style="margin-top:16px;text-align:center"><button type="button" class="hmtfood__load-more button"><?php echo esc_html($en ? 'Load more listings' : 'Daha fazla işletme göster'); ?></button></div><?php endif; ?>
                <p class="hmtfood__photo-note"><?php echo esc_html($en ? 'Images illustrate the type of service, not the specific business. Please confirm before visiting.' : 'Görseller işletmelere ait değil; ilgili hizmet alanını temsil eder. Gitmeden önce işletme bilgilerini teyit ediniz.'); ?></p>
                <p class="hmtfood__empty" hidden><?php echo esc_html($en ? 'No listings match the selected filters.' : 'Bu filtrelere uygun işletme bulunamadı.'); ?></p>
            </section>
            <?php if (!$regulated) { HMT_Zonguldak_Restaurant_Experience_220::membership($lang,$contact,$title,$city_name); } ?>
            <section class="hmtfood__secondary-showcase" aria-label="<?php echo esc_attr($en?'More featured local businesses':'Diğer öne çıkan yerel işletmeler'); ?>">
                <div class="hmtfood__section-head"><h2><?php echo esc_html($en?'Explore featured local profiles':'Yerel İşletme Vitrini'); ?></h2>
                    <span><?php echo esc_html($en?'See richer business presentation':'Gelişmiş işletme tanıtımını keşfet'); ?></span></div>
                <div class="hmtfood__featured-grid">
                    <?php
                    // Upper showcases use indexes 0/1. Never repeat them here.
                    // For sparse three-entry directories there is only one additional
                    // enterprise; the other slots explain profile and claim options.
                    $more = ($shared_stay || $shared_health) ? array() : array_slice($records, 2, 3);
                    $more_types = $regulated ? array('monthly','sponsor','monthly') : array('monthly','editorial','sponsor');
                    foreach ($more as $index=>$record) {
                        self::showcase($record,$topic,$lang,$more_types[$index],$city);
                    }
                    if (count($more)<3) {
                        self::plan_showcase($topic,$lang,'upgrade',$city);
                    }
                    if (count($more)<2) {
                        self::plan_showcase($topic,$lang,'claim',$city);
                    }
                    ?>
                </div>
            </section>
            <?php
            // Retain approved guide text without creating a second, duplicated business directory.
            if ($shared_stay && is_array($data)) {
                // Retain editorial prose, never expose the import inventory again as a directory.
                $data['sections']=array_values(array_filter((array)($data['sections']??array()),static function($section){
                    if (!is_array($section)) return false;
                    foreach ((array)($section['paragraphs']??array()) as $line) if (is_string($line) && preg_match('/ · accommodation(?: · |$)/iu',$line)) return false;
                    return true;
                }));
            }
            if (is_array($data) && (!empty($data['content']) || !empty($data['sections']))) : ?>
                <details class="hmtfood__supplement"><summary><?php echo esc_html($en ? 'More about this topic' : 'Bu konuyla ilgili ayrıntılı rehber'); ?></summary>
                    <?php if (!empty($data['content'])) : ?><p><?php echo esc_html(wp_strip_all_tags((string) $data['content'])); ?></p><?php endif; ?>
                    <?php foreach ((array)($data['sections'] ?? array()) as $section) : if (!is_array($section) || empty($section['heading'])) { continue; } ?>
                        <h3><?php echo esc_html((string)$section['heading']); ?></h3>
                        <?php foreach ((array)($section['paragraphs'] ?? array()) as $text) : if (is_string($text)) : ?><p><?php echo esc_html($text); ?></p><?php endif; endforeach; ?>
                        <?php if ($shared_health) : foreach ((array) ($section['links'] ?? array()) as $link) :
                            if (!is_array($link) || !is_string($link['url'] ?? null) || !is_string($link['label'] ?? null)) { continue; }
                            $url = esc_url($link['url'], array('https'));
                            if (strpos($url, 'https://') !== 0 || trim($link['label']) === '') { continue; }
                            ?><p><a href="<?php echo $url; ?>"><?php echo esc_html($link['label']); ?> ↗</a></p><?php
                        endforeach; endif; ?>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        </section>
        <?php
        return true;
    }
    /** Two different named, catalogued local businesses for each non-directory guide. */
    private static function context_business($topic,$position) {
        $choices=array(
            'places'=>array('ZNG-021','ZNG-065'),
            'holiday_planner'=>array('ZNG-065','ZNG-021'),
            'events'=>array('ZNG-005','ZNG-022'),
            'beaches'=>array('ZNG-025','ZNG-014'),
            'history'=>array('ZNG-068','ZNG-004'),
            'education'=>array('ZNG-066','ZNG-005'),
            'municipality'=>array('ZNG-071','ZNG-068'),
            'sports'=>array('ZNG-065','ZNG-021'),
            'about'=>array('ZNG-021','ZNG-014'),
        );
        $id=$choices[$topic][$position-1]??'';
        if ($id==='') {return null;}
        $file=__DIR__.'/zonguldak-73-candidates.json';
        $records=is_readable($file)?json_decode((string)file_get_contents($file),true):array();
        if(!is_array($records)){return null;}
        foreach($records as $row){if(is_array($row)&&($row['id']??'')===$id){return $row;}}
        return null;
    }
    public static function ad_slot($city,$topic,$lang,$position) {
        if ($city !== 'zonguldak' || !self::enabled($city,$lang,$topic) || self::business_count($city,$topic,$lang)!==0
            || !in_array($position,array(1,2),true)){return;}
        $record=self::context_business($topic,$position);
        if(!$record){return;}
        $en=$lang==='en';
        $name=sanitize_text_field((string)$record['title']);
        $district=self::district(sanitize_text_field((string)($record['district']??'')));
        $category=sanitize_text_field((string)($record['category']??''));
        $localize=$en && in_array($topic,array('accommodation','shopping','transport','economy'),true);
        $district_label=$localize?HMT_Zonguldak_Listing_Tier_300::localized_text($district,'en-districts'):$district;
        $category_label=$localize?HMT_Zonguldak_Listing_Tier_300::localized_text($category,'en-categories'):$category;
        $address=sanitize_text_field((string)($record['address']??''));
        $phone=preg_replace('/[^0-9+]/','',(string)($record['phone']??''));
        $business_topic=(string)$record['topic'];
        $image=HMT_Zonguldak_Listing_Tier_300::photo_for((string)($record['id']??''),$business_topic);
        $fallback=self::image($business_topic);
        $city_label = $city === 'zonguldak' ? 'Zonguldak' : (class_exists('HMT_Registry') ? (HMT_Registry::province($city)['tr'] ?? ucfirst($city)) : ucfirst($city));
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', '.$city_label.', Türkiye');
        $listing = home_url($en?'/en/contact-us/':'/iletisim/');
        $badge=$position===1?($en?'HELLO MY RECOMMENDS':'HELLO MY ÖNERİYOR'):($en?'SPONSORED PROMOTION':'SPONSORLU TANITIM');
        ?>
        <aside class="hmtmotion__context-ad hmtmotion__context-ad--<?php echo (int)$position; ?> hmtmotion__context-ad--real" aria-label="<?php echo esc_attr($en?'Relevant local business':'Konuyla ilgili yerel işletme'); ?>">
            <img class="hmtmotion__context-ad-art" src="<?php echo esc_url($image); ?>" data-fallback="<?php echo esc_url($fallback); ?>" alt="<?php echo esc_attr($en?'Representative category artwork':'İşletmeye ait olmayan temsili kategori görseli'); ?>" loading="eager" decoding="async">
            <div class="hmtmotion__context-ad-copy">
                <span class="hmtmotion__context-ad-kicker"><?php echo esc_html($badge); ?></span>
                <h3><?php echo esc_html($name); ?></h3>
                <p class="hmtmotion__context-ad-meta"><?php echo esc_html($district_label.' · '.$category_label); ?></p>
                <?php if($address!==''): ?><p class="hmtmotion__context-ad-address"><?php echo esc_html($address); ?></p><?php endif; ?>
                <div class="hmtmotion__context-ad-actions">
                    <?php if(strlen($phone)>=7) : ?><a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($en?'Call':'Ara'); ?></a><?php endif; ?>
                    <a href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($en?'Directions':'Yol Tarifi'); ?></a>
                    <a href="<?php echo esc_url($listing); ?>"><?php echo esc_html($en?'Promote your business':'İşletmeni tanıt'); ?></a>
                </div>
            </div>
        </aside>
        <?php
    }
}
