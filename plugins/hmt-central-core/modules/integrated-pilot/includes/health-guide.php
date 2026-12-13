<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Health_Guide {
    public const TOPICS = array('hospitals','dentistry','pharmacies','private_clinics','opticians','hearing_aids','medical','psychology');

    public const SHARED_TOPICS = array('health', 'pharmacies', 'private_clinics', 'dentistry',
        'psychology', 'opticians', 'hearing_aids', 'medical');

    public static function labels($lang) {
        return $lang === 'en'
            ? array('health'=>'Healthcare Guide', 'hospitals'=>'Hospitals')
            : array('health'=>'Sağlık Rehberi', 'hospitals'=>'Hastaneler');
    }

    public static function data($city, $key, $lang) {
        if (!in_array($lang, array('tr', 'en'), true)
            || !is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city)
            || !in_array($key, array_merge(self::SHARED_TOPICS, array('hospitals')), true)) {
            return null;
        }
        static $pool;
        static $topic_files = array();
        $dir = dirname(__DIR__) . '/data/';
        $file_key = $key . ':' . $city;
        if (!array_key_exists($file_key, $topic_files)) {
            $path = $dir . $key . '/' . $city . '.json';
            $topic_files[$file_key] = in_array($key, self::SHARED_TOPICS, true) && is_readable($path)
                ? json_decode((string) file_get_contents($path), true) : null;
        }
        $file = $topic_files[$file_key];
        if (is_array($file) && ($file['province'] ?? null) === $city && ($file['topic'] ?? null) === $key
            && array_key_exists($lang, $file)) {
            $row = $file[$lang];
        } else {
            if ($pool === null) {
                $path = $dir . 'health-directory.json';
                $pool = is_readable($path) ? json_decode((string) file_get_contents($path), true) : array();
            }
            $row = $pool[$city][$key][$lang] ?? null;
        }
        if (!is_array($row) || ($row['editorial_status'] ?? '') !== 'approved'
            || !is_string($row['content'] ?? null) || trim($row['content']) === '') {
            return null;
        }
        foreach (array('city' => $city, 'topic' => $key, 'lang' => $lang) as $field => $value) {
            if (array_key_exists($field, $row) && $row[$field] !== $value) {
                return null;
            }
            $row[$field] = $value;
        }
        return $row;
    }

    /** Empty guide copy is localised and deliberately contains no local claims. */
    public static function empty_guide($city, $key, $lang) {
        if (!in_array($key, self::SHARED_TOPICS, true) || !in_array($lang, array('tr', 'en'), true)
            || !class_exists('HMT_Registry') || !HMT_Registry::province($city)) {
            return null;
        }
        return array(
            'city' => $city, 'topic' => $key, 'lang' => $lang,
            'content' => $lang === 'en' ? 'Local information for this guide is being prepared.'
                : 'Bu rehberin yerel bilgileri hazırlanıyor.',
        );
    }

    public static function cards($root, $lang, $rows) {
        if (!$root || !$rows) { return; }
        $en = $lang === 'en';
        $scope=function_exists('hmt_dc_renderer_visual_scope') ? hmt_dc_renderer_visual_scope('health') : null;
        if ($scope && $scope['root']===$root && $scope['lang']===$lang) {
            foreach ($rows as $key=>$row) {
                $url=$key==='hospitals' ? '' : apply_filters('hmt_integrated_topic_url','',$scope['city'],$key,$lang);
                if (!$url) unset($rows[$key]);
                else $rows[$key]['physical_url']=$url;
            }
            if (!$rows) return;
        }
        echo '<section id="hmtip-health-categories"><h2 class="hmtip__sectiontitle">'
            . esc_html($en ? 'What are you looking for?' : 'Ne Arıyorsunuz?') . '</h2><div class="hmtip__grid hmtmotion__health-cards">';
        foreach ($rows as $key => $row) {
            $url = $row['physical_url'] ?? add_query_arg('hmt_konu', $key, get_permalink($root));
            echo '<article class="hmtip__card"><div class="hmtip__cardhead"><h3><a href="' . esc_url($url) . '">'
                . esc_html($row['label']) . '</a></h3></div><p>' . esc_html($row['summary'])
                . '</p><a class="hmtip__link" href="' . esc_url($url) . '" aria-label="'
                . esc_attr(($en ? 'Open the guide: ' : 'Rehberi aç: ') . $row['label']) . '">'
                . esc_html($en ? 'Open the guide' : 'Rehberi aç') . ' →</a></article>';
        }
        echo '</div></section>';
    }

    public static function directory($city, $key, $lang) {
        $en = $lang === 'en';
        $links = HMT_IP_Motion_City::business_pages($lang);
        if ($en) { $links += HMT_IP_Motion_City::business_pages('tr'); }
        $records = HMT_IP_Integrations_070::businesses(array(), $city, $lang, $key);
        echo '<section class="hmtmotion__topic-section hmtmotion__health-directory" id="hmtip-health-directory"><h3>'
            . esc_html($en ? 'Local provider directory' : 'Yerel sağlık ve işletme rehberi') . '</h3>';
        if ($records) {
            echo '<ul>';
            foreach ($records as $record) {
                echo '<li><a href="' . esc_url($record['url']) . '">' . esc_html($record['title']) . '</a></li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . esc_html($en ? 'There are no verified directory entries to show here yet. See the official sources in this guide.'
                : 'Bu başlıkta gösterilecek doğrulanmış rehber kaydı henüz yok. Kurum bilgileri için sayfadaki resmî kaynaklara bakabilirsiniz.') . '</p>';
        }
        if ($links) {
            echo '<p>' . esc_html($en ? 'Providers can submit or update their public contact, location and service details through the business directory.'
                : 'Kurum ve işletme sahipleri açık iletişim, konum ve hizmet bilgilerini işletme rehberinden ekleyebilir ve güncelleyebilir.') . '</p><div class="hmtmotion__topic-actions">';
            foreach ($links as $action => $link) {
                $label = $action === 'add' ? ($en ? 'Add your business' : 'İşletmeni Ekle') : ($en ? 'Business dashboard' : 'İşletme Girişi');
                echo '<a href="' . esc_url($link['url']) . '">' . esc_html($label) . ' →</a>';
            }
            echo '</div>';
        }
        echo '</section>';
    }
}
