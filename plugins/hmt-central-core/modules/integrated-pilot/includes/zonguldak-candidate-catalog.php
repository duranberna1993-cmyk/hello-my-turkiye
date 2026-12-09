<?php
if (!defined('ABSPATH')) { exit; }
/** 73 original research candidates. TEST ONLY: no new posts, meta, Directorist rows or sponsorships. */
final class HMT_IP_Zonguldak_Candidate_Catalog_140 {
    private static function in_test_site($topic) {
        if (in_array($topic, array('holiday_planner', 'hospital', 'hospitals'), true)) {
            return trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/') === 'hmt-test';
        }
        return (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null);
    }
    private static function data() {
        $path = __DIR__ . '/zonguldak-73-candidates.json';
        if (!is_readable($path)) { return array(); }
        $rows = json_decode((string) file_get_contents($path), true);
        return is_array($rows) ? $rows : array();
    }
    public static function render($city, $topic, $lang) {
        if (!self::in_test_site($topic) || $city !== 'zonguldak'
            || !in_array($lang, array('tr','en'), true)) { return 0; }
        $rows = array();
        foreach (self::data() as $row) {
            if (!is_array($row) || ($row['topic'] ?? '') !== $topic) { continue; }
            $rows[] = $row;
        }
        if (!$rows) { return 0; }
        $en = $lang === 'en';
        echo '<section class="hmtmotion__research-catalog" aria-label="' . esc_attr($en ? 'Business research candidates' : 'İşletme araştırma adayları') . '">';
        echo '<header class="hmtmotion__research-intro"><span>' . esc_html($en ? 'TEST DIRECTORY' : 'TEST REHBERİ') . '</span>';
        echo '<h2>' . esc_html($en ? 'Zonguldak business directory' : 'Zonguldak işletme rehberi') . '</h2>';
        echo '<p>' . esc_html($en ? 'Business details are collected from directory, map and official sources. Please confirm before visiting; no paid placements are implied.'
          : 'İşletmelerin iletişim bilgileri harita, rehber ve kurum kayıtlarından derlenmiştir. Gitmeden önce güncelliğini kontrol edin; burada ücretli tanıtım bulunmaz.') . '</p></header>';
        echo '<div class="hmtmotion__research-grid">';
        foreach ($rows as $item) {
            // Already shown separately via verified official-site cards, avoid duplicates.
            if (in_array($item['id'] ?? '', array('ZNG-021','ZNG-022','ZNG-039'), true)) { continue; }
            $name = sanitize_text_field($item['title'] ?? '');
            $district = sanitize_text_field($item['district'] ?? '');
            $cat = sanitize_text_field($item['category'] ?? '');
            $confirmed = ($item['source_confirmed'] ?? false) === true;
            $addr = sanitize_text_field($item['address'] ?? '');
            $site = esc_url((string) ($item['url'] ?? ''), array('https'));
            $phone = preg_replace('/[^+0-9]/', '', (string) ($item['phone'] ?? ''));
            if (strlen($phone) < 7 || strlen($phone) > 16) { $phone = ''; }
            $has_exact_location = ($addr !== '' && ($item['location_quality'] ?? '') === 'sokak_veya_kapi_bilgisi');
            // Topic imagery is illustrative, NOT a photo of the named business.
            $art = plugins_url('assets/zonguldak-hmt-original/' . rawurlencode($topic) . '.webp', dirname(__DIR__) . '/hmt-integrated-pilot.php');
            if (!$name || !$district) { continue; }
            echo '<article class="hmtmotion__research-card" id="hmt-zng-' . esc_attr(sanitize_html_class((string) ($item['id'] ?? ''))) . '">';
            echo '<div class="hmtmotion__research-art" role="img" aria-label="' . esc_attr($en ? 'Category illustration, not a photograph of the business' : 'Kategori illüstrasyonu; işletmenin gerçek fotoğrafı değildir') . '" style="background-image:url(' . esc_url($art) . ')"></div>';
            echo '<div class="hmtmotion__research-cardhead">';
            echo '<span class="hmtmotion__research-marker" aria-hidden="true">✦</span>';
            echo '<span class="hmtmotion__research-status">' . esc_html($confirmed
                ? ($en ? 'Source record available' : 'Kaynak kaydı mevcut')
                : ($en ? 'Directory listing' : 'Rehber kaydı')) . '</span></div>';
            echo '<h3>' . esc_html($name) . '</h3>';
            echo '<p class="hmtmotion__research-category">' . esc_html($cat) . ' · ' . esc_html($district) . '</p>';
            if ($addr) { echo '<p class="hmtmotion__research-address">' . esc_html($addr) . '</p>'; }
            if ($phone) { echo '<p class="hmtmotion__research-phone">' . esc_html($phone) . '</p>'; }
            echo '<div class="hmtmotion__research-actions">';
            if ($site) { echo '<a href="' . $site . '" target="_blank" rel="noopener noreferrer">'
              . esc_html($en ? 'Website' : 'Web sitesi') . ' ↗</a>'; }
            if ($phone) {
                echo '<a href="tel:' . esc_attr($phone) . '">' . esc_html($en ? 'Call' : 'Ara') . ' ↗</a>';
            }
            $query = $has_exact_location ? $name . ', ' . $addr : $name . ', ' . $district . ', Zonguldak, Türkiye';
            $map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
            echo '<a href="' . esc_url($map) . '" target="_blank" rel="noopener noreferrer">'
              . esc_html($addr ? ($en ? 'Find location' : 'Haritada bul') : ($en ? 'Search map' : 'Haritada ara')) . ' ↗</a>';
            echo '</div></article>';
        }
        echo '</div></section>';
        return count($rows);
    }
}
