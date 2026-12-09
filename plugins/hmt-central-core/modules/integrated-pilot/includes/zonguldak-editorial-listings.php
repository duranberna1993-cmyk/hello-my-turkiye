<?php
/**
 * Zonguldak editorial directory seed (test only).
 * Dates: manually checked against businesses' own official websites, 20 Nov 2026.
 * Not paid placements, bookings, or advertisements. Do not use unrelated imagery.
 * Additional businesses should come through the existing verified provider filter.
 */
if (!defined('ABSPATH')) { exit; }
if (!function_exists('hmt_ip_zonguldak_editorial_listings_130')) {
    function hmt_ip_zonguldak_editorial_listings_130($records, $city, $topic, $lang) {
        if ($city !== 'zonguldak' || !in_array($lang, array('tr','en'), true)
            || !in_array($topic, array('accommodation','restaurants'), true)) {
            return $records;
        }
        if (!is_array($records)) { $records = array(); }
        $places = array(
            'accommodation' => array(
                array('title'=>'Dedeman Zonguldak', 'category'=>'Otel', 'district'=>'Merkez',
                    'address'=>'İncivez Mahallesi, Milli Egemenlik Caddesi No:128/101, Zonguldak',
                    'phone'=>'+903722910000',
                    'url'=>'https://www.dedeman.com/oteller/dedeman-zonguldak'),
                array('title'=>'Büyük Anadolu Ereğli Hotel', 'category'=>'Otel', 'district'=>'Karadeniz Ereğli',
                    'address'=>'Örencik Mahallesi, Sahil Bulvarı No:2, 67313 Karadeniz Ereğli/Zonguldak',
                    'phone'=>'+903723180088',
                    'url'=>'https://www.buyukanadoluereglihotel.com/'),
                array('title'=>'Staron Otel', 'category'=>'Otel', 'district'=>'Merkez',
                    'address'=>'On Temmuz Mahallesi, Acılık Caddesi No:27, Zonguldak',
                    'phone'=>'+903722521616',
                    'url'=>'https://www.staronotel.com/'),
            ),
            // Restaurant research catalog already contains the agreed 20 records.
            // Do not add a 21st, unrelated Panorama card on top of that set.
            'restaurants' => array(),
        );
        foreach ($places[$topic] as $item) {
            $item['city'] = 'zonguldak';
            $item['topic'] = $topic;
            $item['lang'] = $lang;
            $item['verified'] = true; // Existence and official web address checked; NOT operating hours.
            if ($lang === 'en') {
                $item['category'] = $topic === 'restaurants' ? 'Restaurant' : 'Hotel';
            }
            $records[] = $item;
        }
        return $records;
    }
    add_filter('hmt_integrated_verified_topic_businesses', 'hmt_ip_zonguldak_editorial_listings_130', 20, 4);
}
