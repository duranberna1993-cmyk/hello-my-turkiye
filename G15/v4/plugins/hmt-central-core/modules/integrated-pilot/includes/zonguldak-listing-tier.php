<?php
/**
 * HMT Zonguldak listing visibility policy, shared by restaurant and other directory guides.
 * Standard research entries are NOT automatically signed-up members or advertisers.
 * Full contact data is retained in the internal catalog but omitted from standard card HTML.
 */
if (!defined('ABSPATH')) { exit; }
final class HMT_Zonguldak_Listing_Tier_300 {
    public static function photo_for($id,$topic) {
        $id = strtolower(sanitize_html_class((string)$id));
        if (preg_match('/^zng-[0-9]{3}$/', $id)
            && is_file(dirname(__DIR__) . '/assets/zonguldak-business-art/' . $id . '.webp')) {
            return plugins_url('assets/zonguldak-business-art/' . $id . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
        }
        return plugins_url('assets/zonguldak-hmt-original/' . sanitize_file_name((string)$topic) . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
    }
    private static function map_url($name,$district) {
        // A free listing opens a named place search, not the undisclosed full record address.
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name . ', ' . $district . ', Zonguldak, Türkiye');
    }
    public static function localized_text($value,$group) {
        $labels=array(
            'en-districts'=>array(
                'Merkez'=>'Central district','Karadeniz Ereğli'=>'Karadeniz Ereğli','Ereğli'=>'Karadeniz Ereğli',
                'Çaycuma'=>'Çaycuma','Alaplı'=>'Alaplı','Devrek'=>'Devrek','Gökçebey'=>'Gökçebey',
                'Kilimli'=>'Kilimli','Kozlu'=>'Kozlu',
            ),
            'en-categories'=>array(
                'Otel'=>'Hotel','Otel / spa'=>'Hotel / spa','Pansiyon'=>'Guesthouse','Bungalov'=>'Bungalow',
                'Bungalov / pansiyon'=>'Bungalow / guesthouse','Apart otel'=>'Apart hotel','Kamp / karavan'=>'Camping / caravan',
                'Baston / el sanatları'=>'Walking sticks / handicrafts','Yöresel ürünler'=>'Local products',
                'Araç kiralama'=>'Car rental','Taksi'=>'Taxi','Tur / transfer'=>'Tour / transfer',
                'Demir çelik üretimi'=>'Iron and steel production','Çelik üretimi'=>'Steel production',
                'Seramik / vitrifiye'=>'Ceramics / vitreous china',
            ),
        );
        $value=(string)$value;
        return isset($labels[$group][$value])?$labels[$group][$value]:$value;
    }
    public static function render_card($row,$topic,$lang,$food_filter='') {
        $en=$lang==='en';
        $name=sanitize_text_field((string)($row['title']??''));
        $district=sanitize_text_field((string)($row['district']??''));
        $category=sanitize_text_field((string)($row['category']??''));
        $id=sanitize_html_class((string)($row['id']??''));
        if ($name==='' || $id==='') { return; }
        // These are EXPLICIT, separate, validated statuses. Existing research records lack them.
        $claimed = ($row['ownership_verified']??false)===true;
        $premium = $claimed && ($row['premium_plan_active']??false)===true;
        $paid = ($row['advertiser']??false)===true && ($row['ad_contract_verified']??false)===true;
        $editorial = ($row['approved']??false)===true && ($row['editorial_approval_verified']??false)===true;
        // Three real, named businesses receive a complimentary HMT showcase.
        // The owner has selected these slots as editor/publisher. A complimentary
        // showcase does not state or imply that the business purchased advertising.
        // HMT publisher-approved complimentary pilot profiles; the upper and lower
        // showcases have different businesses. Never infer actual subscription payment.
        $special = $topic === 'restaurants' ? array(
            'ZNG-001' => 'editorial',
            'ZNG-014' => 'publisher_funded_promotion',
            'ZNG-003' => 'editorial',
            'ZNG-005' => 'publisher_funded_promotion',
            'ZNG-004' => 'publisher_granted_enhanced',
        ) : array();
        // Shared tier classification for the 11 other business topics, without editing
        // the source catalog or giving all researched listings a paid profile.
        if ($topic !== 'restaurants') {
            $nonrestaurant = array(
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
            $special = $nonrestaurant[$topic] ?? array();
        }
        $grant = $special[$id] ?? '';
        $editorial = $editorial || $grant === 'editorial';
        $expanded = $premium || $paid || $grant !== '';
        $district_display=($district==='Ereğli'?'Karadeniz Ereğli':$district);
        $district_filter=sanitize_title($district_display);
        $category_filter=$food_filter!==''?$food_filter:sanitize_title($category);
        $localize_catalog=$en && in_array($topic,array('accommodation','shopping','transport','economy'),true);
        $district_label=$localize_catalog?self::localized_text($district_display,'en-districts'):$district_display;
        $category_label=$localize_catalog?self::localized_text($category,'en-categories'):$category;
        $phone=preg_replace('/[^0-9+]/','',(string)($row['phone']??''));
        if (strlen($phone)<7 || strlen($phone)>16) { $phone=''; }
        $map=self::map_url($name,$district_display);
        // Each catalogued business ID has its own illustrative image file.
        // Records retain their full data; only presentation is tier-dependent.
        $photo = self::photo_for($id, $topic);
        $fallback=plugins_url('assets/zonguldak-hmt-original/' . $topic . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
        $claim_base=$localize_catalog?($en?get_permalink(1535):get_permalink(1202)):home_url($en?'/en/contact-us/':'/iletisim/');
        $claim=add_query_arg(array('hmt_basvuru'=>'isletme-sahiplenme','hmt_isletme'=>$name),$claim_base);
        $type=$expanded?'enhanced':'basic';
        ?>
        <article class="hmtfood__card hmtfood__card--<?php echo esc_attr($type); ?>" id="hmt-zng-<?php echo esc_attr($id); ?>" data-district="<?php echo esc_attr($district_filter); ?>" data-food="<?php echo esc_attr($category_filter); ?>">
          <div class="hmtfood__card-media">
            <img src="<?php echo esc_url($photo); ?>" data-fallback="<?php echo esc_url($fallback); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr($en?'Category illustration, not a photo of the business':'İşletmeye ait olmayan kategori görseli'); ?>">
            <?php if ($expanded && $paid && !$grant) : ?><span class="hmtfood__ribbon hmtfood__ribbon--paid"><?php echo esc_html($en?'Advertisement':'Reklam'); ?></span><?php endif; ?>
          </div>
          <div class="hmtfood__card-body">
            <?php if ($grant !== '') : ?>
              <span class="hmtfood__listing-label hmtfood__listing-label--<?php echo esc_attr($grant); ?>"><?php
                $labels = array(
                    'editorial' => $en ? 'HELLO MY RECOMMENDS' : 'HELLO MY ÖNERİYOR',
                    'publisher_funded_promotion' => $en ? 'SPONSORED PROMOTION' : 'SPONSORLU TANITIM',
                    'publisher_granted_enhanced' => $en ? 'MONTHLY PLAN BENEFITS' : 'AYLIK ÜYELİK AVANTAJLARI'
                );
                // Healthcare categories must not imply a medical recommendation.
                $regulated = in_array($topic,array('medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'),true);
                if ($regulated && $grant === 'editorial') { echo esc_html($en ? 'FEATURED PROFILE' : 'GELİŞMİŞ PROFİL'); }
                else { echo esc_html($labels[$grant]); }
              ?></span>
            <?php else : ?><span class="hmtfood__listing-label"><?php echo esc_html($en?'BASIC DIRECTORY ENTRY':'TEMEL REHBER KAYDI'); ?></span><?php endif; ?>
            <h3><?php echo esc_html($name); ?></h3>
            <p class="hmtfood__meta"><?php echo esc_html($district_label . ' · ' . $category_label); ?></p>
            <?php if ($expanded) :
                $address=sanitize_text_field((string)($row['address']??''));
                $web=esc_url((string)($row['url']??''),array('https'));
                if (!preg_match('~^https://~i',$web)) { $web=''; }
            ?>
              <?php if ($address!=='') : ?><p class="hmtfood__address"><?php echo esc_html($address); ?></p><?php endif; ?>
              <?php if ($phone!=='') : ?><p class="hmtfood__phone"><?php echo esc_html($phone); ?></p><?php endif; ?>
              <?php if (!empty($row['description'])) : ?><p class="hmtfood__description"><?php echo esc_html(sanitize_text_field($row['description'])); ?></p><?php endif; ?>
              <?php if ($web!=='') : ?><p class="hmtfood__web"><a href="<?php echo esc_url($web); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($en?'Visit website':'Web sitesi'); ?> ↗</a></p><?php endif; ?>
            <?php endif; ?>
            <div class="hmtfood__actions">
              <?php if ($phone!=='') : ?><a class="hmtfood__action--primary" href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($en?'Call':'Ara'); ?></a><?php endif; ?>
              <a href="<?php echo esc_url($map); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($en?'Open map':'Haritada Gör'); ?></a>
            </div>
            <?php if (!$expanded) : ?>
              <p class="hmtfood__upgrade-hint"><?php echo esc_html(($en && $topic==='accommodation')?'The business owner can claim this listing to update profile details.':($en?'This is a basic directory entry. The owner can request an enhanced profile.':'Temel rehber kaydı. İşletme sahibi profilini geliştirerek ek bilgilerini sunabilir.')); ?></p>
            <?php endif; ?>
            <a class="hmtfood__claim" href="<?php echo esc_url($claim); ?>"><?php echo esc_html($en?'Request business ownership':'İşletmemi sahiplen'); ?> →</a>
          </div>
        </article>
        <?php
    }
}
