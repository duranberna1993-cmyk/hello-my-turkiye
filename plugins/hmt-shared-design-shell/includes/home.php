<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_Shell_Home {
    private const IDS = array('tr'=>377,'en'=>1498);
    private const ORDER = array('hero','welcome','discovery','upper','map','featured','regions','seasons','heritage','travel','assistant','about','lower','closing');
    private const DISCOVERY = array(
        'weekend'=>array('at-rotalar','route'), 'nature'=>array('at-nature','leaf'),
        'culture'=>array('at-civilizations','district'), 'food'=>array('at-food','sofra'),
        'beaches'=>array('at-yerler','fish'), 'health'=>array('at-travel-styles','rosette'),
    );
    private const OPTION = 'hmt_shared_home_design';
    private static $banner_language = '';

    private static function staging(): bool {
        return class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path() !== null
            && wp_parse_url(home_url('/'), PHP_URL_HOST) === 'staging.hellomyturkiye.com'
            && strtolower($_SERVER['HTTP_HOST'] ?? '') === 'staging.hellomyturkiye.com';
    }

    public static function language(int $id): string {
        if (!self::staging() || !is_front_page() || !is_page() || is_search() || is_feed()
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')
            || !function_exists('pll_home_url')) { return ''; }
        $lang = array_search($id, self::IDS, true);
        if (!$lang) { return ''; }
        foreach (self::IDS as $locale=>$page) {
            if (get_post_type($page) !== 'page' || get_post_status($page) !== 'publish'
                || get_post_field('post_password', $page) || (int) pll_get_post($id, $locale) !== $page
                || pll_get_post_language($page, 'slug') !== $locale) { return ''; }
        }
        return $lang;
    }

    public static function banner_language(int $id): string {
        if (self::$banner_language === '') { return ''; }
        $lang = self::language($id);
        return $lang !== '' && self::$banner_language === $lang ? $lang : '';
    }

    private static function copy(): array {
        return array(
            'tr'=>array(
                'brand'=>'HELLO MY TÜRKİYE',
                'eyebrow'=>'81 İL. SINIRSIZ KEŞİF.',
                'hero_intro'=>'Doğudan batıya, Karadeniz\'den Akdeniz\'e; Türkiye\'nin eşsiz doğasını, binlerce yıllık tarihini, zengin mutfağını ve şehir yaşamını keşfedin. Bir sonraki yolculuğunuz burada başlasın.',
                'cities'=>'Şehirleri Keşfet',
                'map_pick'=>'Haritadan Seç',
                'search'=>'Türkiye’de ara',
                'submit'=>'Ara',
                'discovery'=>'Türkiye’yi nasıl keşfetmek istersiniz?',
                'featured'=>'Türkiye\'den Bir Şehir, Binlerce Hikâye',
                'featured_title'=>'Karaelmasın Şehri · Karadeniz\'in Ritmi',
                'featured_intro'=>'Karadeniz\'in yemyeşil doğasıyla kömür madenciliğinin köklü geçmişini buluşturan Zonguldak; sahilleri, mağaraları, tarihi mirası ve kendine özgü şehir kültürüyle keşfedilmeyi bekliyor.',
                'city'=>'Şehri Keşfet',
                'places'=>'Gezilecek Yerler',
                'restaurants'=>'Restoranlar',
                'transport'=>'Ulaşım',
                'travel'=>'Yolculuğunuzu planlayın',
                'bus'=>'Otobüs Bileti',
                'flight'=>'Uçak Bileti',
                'accommodation'=>'Konaklama',
                'tours'=>'Turlar ve Aktiviteler',
                'car'=>'Araç Kiralama',
                'planner'=>'Tatil Planlayıcı',
                'assistant'=>'Türkiye\'yi Keşfederken Yanınızdayız',
                'assistant_intro'=>'Nereye gideceğinize karar veremiyor musunuz? Gezilecek yerlerden yöresel lezzetlere, ulaşım seçeneklerinden seyahat önerilerine kadar Hello My Türkiye Asistanı\'na danışın.',
                'add'=>'İşletmeni Ücretsiz Kaydet',
                'open'=>'Rehberi Aç',
                'weekend'=>'Hafta Sonu Kaçamakları',
                'nature'=>'Doğa ve Macera',
                'culture'=>'Tarih ve Kültür',
                'food'=>'Yöresel Lezzetler',
                'beaches'=>'Deniz ve Plajlar',
                'health'=>'Sağlık ve Termal Turizm',
                'welcome'=>'Her Sokağında Bir Hatıra, Her Kapısında Bir Emek',
                'welcome_intro'=>'81 ilin bilinmeyen köşelerini keşfetmek isteyen gezginleri, kendi kültürünün sıcaklığını arayanları ve şehrinin ruhunu yaşatan yerel işletmeleri tek bir çatı altında buluşturuyoruz. Yapay kalıplardan uzak; gerçek mekanlar, samimi insanlar ve unutulmaz yaşanmışlıklarla dolu bu yolculuğa hoş geldiniz.',
                'discovery_intro'=>'Kısa bir kaçamaktan uzun bir keşif yolculuğuna, ilginizi çeken bir deneyimle başlayın.',
                'weekend_desc'=>'Şehrin kalabalığından uzaklaşın. Sahil kasabalarından tarihi yerleşimlere, kısa bir tatilde keşfedebileceğiniz farklı rotalarla tanışın.',
                'nature_desc'=>'Yemyeşil ormanlar, yaylalar, göller, kanyonlar ve yürüyüş rotalarıyla Türkiye\'nin doğal güzelliklerini keşfedin. Mevsime göre kısa bir göl yürüyüşü ya da bir kanyon rotası seçin.',
                'culture_desc'=>'Antik kentlerden Osmanlı mirasına, müzelerden geleneksel mimariye kadar Anadolu\'nun binlerce yıllık hikâyesine yolculuk edin. İmparatorlukların izini sokaklarda, yapılarda ve müze koleksiyonlarında sürün.',
                'food_desc'=>'Her bölgenin kendine özgü mutfağını, geleneksel tariflerini, yerel ürünlerini ve gastronomi kültürünü keşfedin. Rotanızı pazarlar, küçük lokantalar ve üretici dükkânlarıyla zenginleştirin.',
                'beaches_desc'=>'Ege\'nin sakin koylarından Akdeniz\'in turkuaz sularına ve Karadeniz\'in doğal sahillerine uzanan bir keşfe çıkın. Sakin bir mola veya denizle iç içe hareketli bir rota seçin.',
                'health_desc'=>'Türkiye\'nin termal kaynaklarını, kaplıca kültürünü ve dinlenme odaklı seyahat deneyimlerini keşfedin. Sonbahar ve kış rotalarınıza sıcak bir mola ekleyin.',
                'featured_label'=>'ÖNE ÇIKAN ŞEHİR',
                'travel_intro'=>'Bilet seçeneklerinden rota önerilerine, seyahatinizi şekillendirecek kaynakları bir arada bulun.',
                'bus_desc'=>'Türkiye\'nin dört bir yanına ulaşım seçeneklerini keşfedin.',
                'flight_desc'=>'Yolculuğunuz için uçuş seçeneklerini değerlendirin.',
                'accommodation_desc'=>'Seyahatinize uygun konaklama seçeneklerini keşfedin.',
                'tours_desc'=>'Rehberli turlar ve unutulmaz deneyimlerle seyahatinizi zenginleştirin.',
                'car_desc'=>'Kendi rotanızı oluşturmanın özgürlüğünü keşfedin.',
                'planner_desc'=>'İlgi alanlarınıza uygun bir seyahat planı oluşturun.',
                'partner_cta'=>'Seçenekleri Gör',
                'guide_cta'=>'Seyahat Rehberini Aç',
                'unavailable'=>'Türkiye geneli planlayıcı henüz hazır değil',
                'question'=>'Türkiye hakkında ne öğrenmek istersiniz?',
                'ask'=>'Gönder',
                'q1'=>'Hafta sonu nereye gidebilirim?',
                'q2'=>'Türkiye\'nin doğal güzellikleri nelerdir?',
                'q3'=>'Karadeniz\'de nereleri gezmeliyim?',
                'q4'=>'Yöresel lezzetleri nerede deneyebilirim?',
                'regions'=>'Yedi Bölge, Sayısız Güzellik',
                'regions_desc'=>'Marmara\'nın kıtaları birleştiren kıyılarından İç Anadolu\'nun bozkırlarına uzanan bir ülke düşünün. Karadeniz\'de orman ve yaylalar, Ege ve Akdeniz\'de denizle iç içe kentler, Doğu Anadolu\'da yüksek dağlar, Güneydoğu Anadolu\'da taş kentler ve köklü mutfaklar yolculuğun ritmini değiştirir.',
                'regions_cta'=>'Yedi Bölgeyi Keşfet',
                'seasons'=>'Dört Mevsim Türkiye',
                'seasons_intro'=>'Aynı rota, yılın başka bir döneminde bambaşka bir deneyime dönüşebilir.',
                'spring'=>'İlkbahar',
                'spring_desc'=>'Ihlara Vadisi\'nde yürüyüşe çıkın. Gezinizi çiçeklerin açtığı vadilere ve açık hava müzelerine ayırın.',
                'summer'=>'Yaz',
                'summer_desc'=>'Ölüdeniz\'in kıyılarında denize girin, sıcak saatlerden sonra sahil kasabalarında akşama karışın.',
                'autumn'=>'Sonbahar',
                'autumn_desc'=>'Yedigöller\'de ağaçların değişen renkleri arasında yürüyün. Orman rotalarına fotoğraf için zaman ayırın.',
                'winter'=>'Kış',
                'winter_desc'=>'Kış manzaralarının, dağ rotalarının veya sıcak kaplıca sularının peşine düşün.',
                'seasons_cta'=>'Mevsim Rehberini Aç',
                'heritage'=>'Anadolu\'nun Kültürel Mirası',
                'heritage_desc'=>'Efes\'in sütunlu yollarından Avanos\'un çömlek atölyelerine, Anadolu\'nun kültürü hem tarihî yapılarda hem bugün süren geleneklerde yaşar. Bir ören yerini gezdikten sonra bir atölyeye uğrayın ve zanaatın gündelik hayattaki yerini keşfedin.',
                'heritage_cta'=>'Kültür Rehberini Aç',
                'about'=>'Hello My Türkiye Nedir?',
                'about_desc'=>'Hello My Türkiye, Türkiye\'nin 81 ilini tek bir dijital keşif platformunda buluşturmayı hedefleyen bir seyahat ve şehir rehberidir. Şehirleri tanımak, bir yolculuk planlamak ve yerel emeği keşfetmek isteyenlere aynı çatı altında rehberlik ediyoruz.',
                'closing'=>'Hikâyenin Bir Parçası Olmaya Hazır mısınız?',
                'closing_intro'=>'Türkiye’nin 81 iline yayılan bu büyük buluşmada her yeni durak bir hatıra, her yeni işletme ise bu toprakların yaşayan bir değeridir. İster yeni rotalar keşfetmek için yola çıkın ister yıllardır emek verdiğiniz işletmenizin kapılarını tüm dünyaya açın; burada size her zaman yer var. Şehrinizi keşfetmeye hemen başlayın ya da işletmenizi rehberimize ekleyerek bu samimi hikâyenin bir parçası olun.',
            ),
            'en'=>array(
                'brand'=>'HELLO MY TÜRKİYE',
                'eyebrow'=>'81 PROVINCES. UNLIMITED DISCOVERY.',
                'hero_intro'=>'From east to west, from the Black Sea to the Mediterranean, discover Türkiye’s natural beauty, millennia of history, rich cuisine and city life. Let your next journey begin here.',
                'cities'=>'Explore the Cities',
                'map_pick'=>'Choose on the Map',
                'search'=>'Search Türkiye',
                'submit'=>'Search',
                'discovery'=>'How would you like to explore Türkiye?',
                'featured'=>'One City in Türkiye, a Thousand Stories',
                'featured_title'=>'The City of Black Diamonds · The Rhythm of the Black Sea',
                'featured_intro'=>'Zonguldak brings the green landscapes of the Black Sea together with a deep coal-mining heritage. Explore its beaches, caves, historic sites and distinctive city life.',
                'city'=>'Explore the City',
                'places'=>'Places to Visit',
                'restaurants'=>'Restaurants',
                'transport'=>'Transport',
                'travel'=>'Plan your journey',
                'bus'=>'Bus Tickets',
                'flight'=>'Flight Tickets',
                'accommodation'=>'Accommodation',
                'tours'=>'Tours and Activities',
                'car'=>'Car Rental',
                'planner'=>'Holiday Planner',
                'assistant'=>'Here to Help You Explore Türkiye',
                'assistant_intro'=>'Unsure where to go? Ask the Hello My Türkiye Assistant about places to visit, regional food, transport options and trip ideas.',
                'add'=>'Add Your Business Free',
                'open'=>'Open Guide',
                'weekend'=>'Weekend Getaways',
                'nature'=>'Nature and Adventure',
                'culture'=>'History and Culture',
                'food'=>'Local Flavours',
                'beaches'=>'Sea and Beaches',
                'health'=>'Health and Thermal Tourism',
                'welcome'=>'A Memory on Every Street, a Story Behind Every Door',
                'welcome_intro'=>'We bring together travellers seeking the lesser-known corners of all 81 provinces, people looking for the warmth of a familiar culture, and local businesses that keep the spirit of their cities alive. Welcome to a journey through real places, warm encounters and stories worth remembering.',
                'discovery_intro'=>'Whether you’re planning a short break or a longer trip, start with an experience that speaks to you.',
                'weekend_desc'=>'Take a break from the bustle of the city. Discover routes that fit a short holiday, from seaside towns to historic settlements.',
                'nature_desc'=>'Explore Türkiye’s forests, highland pastures, lakes, canyons and walking trails, each a different way to experience the outdoors. Depending on the season, choose a short lakeside walk or a route through a canyon.',
                'culture_desc'=>'Follow thousands of years of Anatolian history, from ancient cities and Ottoman landmarks to museums and traditional architecture. Look for the traces of past empires in city streets, buildings and museum collections.',
                'food_desc'=>'Discover what makes each region’s food distinctive. Find traditional recipes, local produce and the customs that shape the way people eat.',
                'beaches_desc'=>'Explore the quiet bays of the Aegean, the turquoise waters of the Mediterranean and the unspoilt shores of the Black Sea. Choose a quiet stay by the water or a route that takes in several stretches of coast.',
                'health_desc'=>'Discover Türkiye’s thermal springs, bathing traditions and ways to make a little more room for rest when you travel. Build a warm break into an autumn or winter trip.',
                'featured_label'=>'FEATURED CITY',
                'travel_intro'=>'Find practical resources for your trip, from ticket options to ideas for getting around.',
                'bus_desc'=>'Explore bus routes across Türkiye.',
                'flight_desc'=>'Find flight options for your journey.',
                'accommodation_desc'=>'Explore accommodation options that suit your trip.',
                'tours_desc'=>'Add guided tours and memorable activities to your journey.',
                'car_desc'=>'Enjoy the freedom to travel at your own pace.',
                'planner_desc'=>'Plan a holiday around the things you enjoy.',
                'partner_cta'=>'View Options',
                'guide_cta'=>'Open the Travel Guide',
                'unavailable'=>'The nationwide planner is not yet available',
                'question'=>'What would you like to know about Türkiye?',
                'ask'=>'Send',
                'q1'=>'Where could I go for the weekend?',
                'q2'=>'What natural sights should I see in Türkiye?',
                'q3'=>'Where should I go on the Black Sea coast?',
                'q4'=>'Where can I try regional dishes?',
                'regions'=>'Seven Regions, Endless Ways to Explore',
                'regions_desc'=>'Follow the shores of Marmara, where continents meet, to the open steppe of Central Anatolia. Forests and highlands shape the Black Sea coast, while the Aegean and Mediterranean look out to sea. The high mountains of Eastern Anatolia and the stone cities and deeply rooted cuisines of the southeast give every journey a different rhythm.',
                'regions_cta'=>'Explore the Seven Regions',
                'seasons'=>'Türkiye Through Four Seasons',
                'seasons_intro'=>'The same route can feel entirely different at another time of year.',
                'spring'=>'Spring',
                'spring_desc'=>'Walk through the Ihlara Valley and spend time among spring blooms and open-air museums.',
                'summer'=>'Summer',
                'summer_desc'=>'Swim off the shores of Ölüdeniz and spend the cooler evenings in coastal towns.',
                'autumn'=>'Autumn',
                'autumn_desc'=>'Walk through the changing colours of Yedigöller. Leave time to take photographs along the forest paths.',
                'winter'=>'Winter',
                'winter_desc'=>'Seek out snowy landscapes, mountain routes or the warmth of a thermal spring.',
                'seasons_cta'=>'Open the Seasonal Guide',
                'heritage'=>'The Cultural Heritage of Anatolia',
                'heritage_desc'=>'From the colonnaded streets of Ephesus to the pottery workshops of Avanos, Anatolian culture lives on in both its buildings and its traditions. After visiting an archaeological site, stop by a workshop to see how craft remains part of everyday life.',
                'heritage_cta'=>'Open the Culture Guide',
                'about'=>'What Is Hello My Türkiye?',
                'about_desc'=>'Hello My Türkiye is a travel and city guide with a goal of bringing all 81 provinces together on one digital platform. It gives people a place to get to know a city, plan a journey and discover the work of local businesses.',
                'closing'=>'Ready to Be Part of the Story?',
                'closing_intro'=>'Across Türkiye’s 81 provinces, every new stop can become a memory, and every local business keeps a piece of this place alive. Whether you’re looking for a new route or ready to open the doors of the business you’ve built to the wider world, there’s a place for you here. Start exploring your city, or add your business to our guide and become part of the story.',
            ),
        );
    }

    private static function settings(): array {
        $data = get_option(self::OPTION, array());
        $settings = array_replace(array('copy'=>array(),'images'=>array(),'order'=>self::ORDER,'hidden'=>array(),'province'=>'zonguldak'), is_array($data) ? $data : array());
        $settings['order'] = self::section_order((array) $settings['order']);
        return $settings;
    }

    private static function section_order(array $order): array {
        $old = array('hero','upper','discovery','map','featured','travel','assistant','business','lower');
        if ($order === $old) return self::ORDER;
        $order = array_values(array_intersect(array_unique($order),self::ORDER));
        foreach (self::ORDER as $i=>$key) {
            if (in_array($key,$order,true)) continue;
            $next = array_values(array_intersect(array_slice(self::ORDER,$i+1),$order));
            if ($next) array_splice($order,(int) array_search($next[0],$order,true),0,array($key));
            else $order[]=$key;
        }
        $order = array_values(array_diff($order,array('upper')));
        array_splice($order,(int) array_search('discovery',$order,true)+1,0,array('upper'));
        return $order;
    }

    private static function local_image(string $url): string {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $path = preg_replace('~^/hmt-test/~','/',$path);
        if (strpos($path,'/wp-content/uploads/') !== 0 || strpos(rawurldecode($path),'..') !== false
            || !is_file(ABSPATH . ltrim(rawurldecode($path),'/'))) { return ''; }
        return home_url($path);
    }

    private static function image(array $settings, string $slot, string $topic = ''): string {
        $file = self::local_image((string) ($settings['images'][$slot] ?? ''));
        if (!$file && $topic !== '') {
            $file = self::local_image(HMT_IP_Motion_City::approved_cover($settings['province'], $topic, 'tr'));
        }
        if (!$file && $topic === 'home' && $settings['province'] === 'zonguldak') {
            $file = self::local_image('/wp-content/uploads/2026/11/hmt-zonguldak-ana-kapak-neslihan.jpg');
        }
        if (!$file && $topic !== '') {
            $file = self::local_image(HMT_IP_Motion_City::topic_hero_url($settings['province'], $topic, 'tr'));
        }
        return $file ?: ($slot === 'hero' ? self::local_image('/wp-content/uploads/2026/10/turkiye-gezi-rehberi.webp') : '');
    }

    private static function city_url(string $province, string $lang): string {
        $id = HMT_Registry::verified_page_id($province, $lang);
        $url = $id ? get_permalink($id) : '';
        return $url && wp_parse_url($url, PHP_URL_HOST) === 'staging.hellomyturkiye.com' ? $url : '';
    }

    private static function button(string $label, string $url, bool $affiliate = false): string {
        if ($url === '') { return ''; }
        return '<a class="hmt-home-button" href="' . esc_url($url) . '"' . ($affiliate ? ' rel="sponsored"' : '') . '>'
            . esc_html($label) . '</a>';
    }

    private static function ornament(string $name): string {
        $asset = 'assets/ornaments/' . $name . '.svg';
        return '<img aria-hidden="true" class="hmt-home-motif" src="'
            . esc_url(plugins_url($asset, WP_PLUGIN_DIR . '/hmt-design-center/hmt-design-center.php')) . '" alt="">';
    }

    private static function heading(string $id, string $title, string $motif, string $intro = ''): string {
        return '<header class="hmt-home-heading">' . self::ornament($motif)
            . '<h2 id="' . esc_attr($id) . '">' . esc_html($title) . '</h2>'
            . ($intro ? '<p>' . esc_html($intro) . '</p>' : '') . '</header>';
    }

    public static function assets(): void {
        if (!self::language((int) get_queried_object_id())) { return; }
        wp_enqueue_style('hmt-home-tienne','https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap',array(),null);
        wp_enqueue_style('hmt-home-motion',plugins_url('modules/integrated-pilot/assets/motion-city.css',WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php'),array(),'1.3.3');
        wp_enqueue_style('hmt-home-view',plugin_dir_url(dirname(__DIR__) . '/hmt-shared-design-shell.php') . 'assets/home.css',array('hmt-home-motion'),(string)filemtime(dirname(__DIR__) . '/assets/home.css'));
        wp_enqueue_style('hmtcb-pilot',plugins_url('assets/banner.css',WP_PLUGIN_DIR . '/hmt-central-banner/hmt-central-banner.php'),array(),'0.4.4');
        wp_enqueue_style('hmtcb-visual-06',plugins_url('assets/banner-visual-06.css',WP_PLUGIN_DIR . '/hmt-central-banner/hmt-central-banner.php'),array('hmtcb-pilot'),'06.1');
        wp_register_script('hmt-home-assistant-button',false,array(),null,true);
        wp_enqueue_script('hmt-home-assistant-button');
        wp_add_inline_script('hmt-home-assistant-button', <<<'HOME_ASSISTANT'
(function () {
    function setup() {
        const entry = document.querySelector('[data-hmt-home-assistant]');
        if (!entry) return;
        const launch = document.getElementById('hmt-chat-launch');
        const panel = document.getElementById('hmt-chat-panel');
        const form = document.getElementById('hmt-chat-form');
        const input = document.getElementById('hmt-chat-input');
        if (!launch || !panel || !form || !input) return;
        const field = entry.querySelector('#hmt-home-question');
        function ask(value) {
            const question = value.trim();
            if (!question) return;
            if (!panel.getClientRects().length) launch.click();
            input.value = question;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            form.requestSubmit();
        }
        entry.querySelector('form').addEventListener('submit', function (event) {
            event.preventDefault();
            ask(field.value);
        });
        entry.querySelectorAll('[data-hmt-home-question]').forEach(function (button) {
            button.addEventListener('click', function () {
                field.value = button.dataset.hmtHomeQuestion;
                ask(field.value);
            });
        });
        entry.hidden = false;
    }
    window.addEventListener('load', setup, { once: true });
}());
HOME_ASSISTANT
        );
    }

    private static function image_slots(): array {
        return array('hero','featured','weekend','nature','culture','food','beaches','health','regions','heritage','about','spring','summer','autumn','winter');
    }

    private static function editorial_image(array $settings, string $slot, string $alt = ''): string {
        $stock = array(
            'weekend'=>'2026/11/antalya-kaleici.jpg', 'nature'=>'2026/11/ihlara-vadisi-kapadokya2.jpeg',
            'culture'=>'2026/10/efes-antik-kenti.webp', 'food'=>'2026/11/testi-kebabi.jpeg',
            'beaches'=>'2026/11/oludeniz-babadag-mugla.jpg', 'health'=>'2026/11/denizli-pamukkale.jpg',
            'regions'=>'2026/11/kapadokya.webp', 'heritage'=>'2026/11/avanos-canak-comlek-kapadokya.jpeg',
            'about'=>'2026/11/hmt-shopping-turkish-market-pexels-30385807.jpg',
            'spring'=>'2026/11/ihlara-vadisi-kapadokya.jpeg', 'summer'=>'2026/11/oludeniz-mugla.jpg',
            'autumn'=>'2026/10/bolu-yedigoller.jpeg', 'winter'=>'2026/11/denizli-pamukkale.jpg',
        );
        $url = self::local_image((string) ($settings['images'][$slot] ?? ''));
        if (!$url && isset($stock[$slot])) $url = self::local_image('/wp-content/uploads/' . $stock[$slot]);
        if (!$url && $slot === 'featured') $url = self::image($settings, $slot, 'home');
        return $url ? '<img class="hmt-home-photo" decoding="async" src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '">' : '';
    }

    private static function section(string $key, string $title, string $intro, string $icon, string $content): string {
        return '<section id="hmt-home-' . esc_attr($key) . '" class="hmt-home-section" aria-labelledby="hmt-home-title-' . esc_attr($key) . '">'
            . self::heading('hmt-home-title-'.$key, $title, $icon, $intro) . $content . '</section>';
    }

    private static function service_icon(string $service): string {
        $paths = array(
            'bus' => 'M7 22v19m34-19v19M11 38v5m26-5v5M7 27h34M15 33h2m14 0h2M11 38h26a4 4 0 0 0 4-4V19a7 7 0 0 0-7-7H14a7 7 0 0 0-7 7v15a4 4 0 0 0 4 4z',
            'flight' => 'M6 30l15-5 7-15c2-4 5-5 7-4 2 1 2 4 1 6l-5 15 13 9-2 4-16-6-5 9-3-1 1-11-11 3z',
            'accommodation' => 'M5 38V17m38 21V25a3 3 0 0 0-3-3H19v12m-14 0h38M5 25h7a7 7 0 0 1 7 7v2m-7-13h1',
            'tours' => 'M37 21c0 10-13 22-13 22S11 31 11 21a13 13 0 0 1 26 0zM24 15a5 5 0 1 0 0 10 5 5 0 1 0 0-10z',
            'car' => 'M7 29l5-11a5 5 0 0 1 4-3h16a5 5 0 0 1 4 3l5 11M7 29h34v9H7zm5 9v5m24-5v5M12 33h4m16 0h4',
            'planner' => 'M4 11l13-4 14 4 13-4v30l-13 4-14-4-13 4zm13-4v30m14-26v30M9 28l5-7 9 6 8-9 7 3'
        );
        return isset($paths[$service])
            ? '<svg class="hmt-home-service-icon" viewBox="0 0 48 48" aria-hidden="true"><path d="'.esc_attr($paths[$service]).'"/></svg>'
            : self::ornament($service);
    }

    private static function card(string $title, string $intro, string $icon, string $photo, string $action = ''): string {
        return '<article class="hmt-home-card">' . ($photo ? '<div class="hmt-home-card-art">' . $photo . '</div>' : '<div class="hmt-home-service-art">' . self::service_icon($icon) . '</div>')
            . '<div class="hmt-home-card-body">' . ($photo ? self::ornament($icon) : '') . '<h3>' . esc_html($title) . '</h3><p>' . esc_html($intro) . '</p>'
            . ($action ? '<div class="hmt-home-card-action">' . $action . '</div>' : '') . '</div></article>';
    }

    private static function essay(array $copy, array $settings, string $key, string $icon, string $action = ''): string {
        return self::section($key, $copy[$key], '', $icon, '<div class="hmt-home-essay">' . self::editorial_image($settings, $key)
            . '<div><p>' . esc_html($copy[$key.'_desc']) . '</p>' . $action . '</div></div>');
    }

    private static function language_links(string $lang): string {
        $links = '';
        foreach (array('tr'=>'Türkçe','en'=>'English') as $locale=>$name) {
            $url = pll_home_url($locale);
            if ($locale === 'tr' && $lang === 'en') $url = add_query_arg('lang', 'tr', $url);
            $links .= '<a lang="'.$locale.'" hreflang="'.$locale.'" href="'.esc_url($url).'"'
                . ($locale === $lang ? ' aria-current="page"' : '') . '>'.esc_html($name).'</a>';
        }
        return '<div class="hmt-home-languages" aria-label="'.($lang === 'en' ? 'Languages' : 'Diller').'">'.$links.'</div>';
    }

    public static function content(string $original): string {
        $id=(int)get_queried_object_id();
        $lang=self::language($id);
        if (!$lang || !is_main_query() || !in_the_loop() || !class_exists('HMT_IP_Motion_City') || !class_exists('HMT_Registry')) return $original;
        $settings=self::settings();
        $en=$lang==='en';
        $copy=array_replace(self::copy()[$lang],(array)($settings['copy'][$lang]??array()));
        $hub_id=$en?1519:1738;
        $hub=get_post_status($hub_id)==='publish' && pll_get_post_language($hub_id,'slug')===$lang ? (string)get_permalink($hub_id) : '';
        $hub_link=static function($fragment) use ($hub) { return $hub ? $hub . '#' . $fragment : ''; };
        $city=self::city_url($settings['province'],$lang);
        $topic=static function($name) use ($city,$settings) {
            return $city && $settings['province']==='zonguldak' ? add_query_arg('hmt_konu',$name,$city) : '';
        };
        $blocks=array();
        $map_url=!in_array('map',$settings['hidden'],true) && shortcode_exists('hmt_central_map') ? '#hmt-home-map' : '';
        $hero=self::image($settings,'hero');
        $blocks['hero']='<header class="hmt-home-hero"><div class="hmt-home-hero-banner">'.self::ornament('crest-gold')
            . '<p class="hmt-home-brand">'.esc_html($copy['brand']).'</p><h1>'.esc_html($copy['eyebrow']).'</h1>'
            . self::language_links($lang) . '</div><div class="hmt-home-hero-photo">'
            . ($hero?'<img class="hmt-home-hero-image" src="'.esc_url($hero).'" alt="" fetchpriority="high">':'')
            . '<div class="hmt-home-hero-inner"><p>'.esc_html($copy['hero_intro']).'</p>'
            . '<form class="hmt-home-search" role="search" method="get" action="'.esc_url(pll_home_url($lang)).'"><label for="hmt-home-search">'
            . esc_html($copy['search']).'</label><div><input id="hmt-home-search" name="s" type="search" required><button class="hmt-home-button" type="submit">'
            . esc_html($copy['submit']).'</button></div></form><div class="hmt-home-actions">'.self::button($copy['cities'],$hub)
            . self::button($copy['map_pick'],$map_url).'</div></div></div></header>';

        $blocks['welcome']=self::section('welcome',$copy['welcome'],$copy['welcome_intro'],'crest-gold','');
        $grid='';
        foreach (self::DISCOVERY as $key=>list($anchor,$icon)) {
            $photo=self::editorial_image($settings,$key);
            $url=$hub_link($anchor);
            if ($photo && $url) $grid.=self::card($copy[$key],$copy[$key.'_desc'],$icon,$photo,self::button($copy['open'],$url));
        }
        if ($grid) $blocks['discovery']=self::section('discovery',$copy['discovery'],$copy['discovery_intro'],'compass','<div class="hmt-home-grid">'.$grid.'</div>');
        if ($map_url) $blocks['map']='<section id="hmt-home-map" class="hmt-home-section" aria-label="'.esc_attr($copy['map_pick']).'">'.do_shortcode('[hmt_central_map]').'</section>';

        if ($city) {
            $province=HMT_Registry::catalog()['provinces'][$settings['province']]??array();
            $name=$province[$lang]??($province['tr']??ucfirst($settings['province']));
            $title=$settings['province']==='zonguldak' || isset($settings['copy'][$lang]['featured_title']) ? $copy['featured_title'] : '';
            $intro=$settings['province']==='zonguldak' || isset($settings['copy'][$lang]['featured_intro']) ? $copy['featured_intro'] : '';
            $photo=self::editorial_image($settings,'featured',$name);
            $actions=self::button($copy['city'],$city);
            foreach (array('places','restaurants','transport') as $key) $actions.=self::button($copy[$key],$topic($key));
            $blocks['featured']=self::section('featured',$copy['featured'],'','rosette','<article class="hmt-home-feature'
                .($photo?'':' hmt-home-feature--text').'">'.$photo.'<div class="hmt-home-feature-copy">'
                . self::ornament('crest-gold').'<span>'.esc_html($copy['featured_label']).'</span><h3>'.esc_html($name).'</h3>'
                . ($title?'<strong>'.esc_html($title).'</strong>':'') . ($intro?'<p>'.esc_html($intro).'</p>':'')
                . '<div class="hmt-home-actions">'.$actions.'</div></div></article>');
        }

        self::$banner_language=$lang;
        try {
            if (class_exists('HMT_Central_Banner_Pilot')) {
                foreach (array('upper'=>'top','lower'=>'bottom') as $key=>$position) {
                    if (!in_array($key,$settings['hidden'],true)) $blocks[$key]=HMT_Central_Banner_Pilot::render('turkiye','home',$position,$lang);
                }
            }
            $offers=array_column(HMT_IP_Motion_City::city_affiliate_offers('turkiye',$lang),'url','title');
        } finally { self::$banner_language=''; }
        $bus=$offers['Bilet.com']??'';
        $travel=array(
            'bus'=>array($bus,true),'flight'=>array($bus,true),
            'accommodation'=>array($hub_link('at-ulasim'),false),'tours'=>array($offers['GetYourGuide']??'',true),
            'car'=>array($hub_link('at-ulasim'),false),'planner'=>array('',false)
        );
        $grid='';
        foreach ($travel as $key=>list($url,$affiliate)) {
            $action=$key==='planner' ? '<span class="hmt-home-unavailable">'.esc_html($copy['unavailable']).'</span>'
                : self::button($copy[$affiliate?'partner_cta':'guide_cta'],$url,$affiliate);
            $grid.=self::card($copy[$key],$copy[$key.'_desc'],$key,'',$action);
        }
        $blocks['travel']=self::section('travel',$copy['travel'],$copy['travel_intro'],'route','<div class="hmt-home-grid hmt-home-services">'.$grid.'</div>');

        $questions='';
        foreach (array('q1','q2','q3','q4') as $key) {
            $questions.='<button type="button" data-hmt-home-question="'.esc_attr($copy[$key]).'">'.esc_html($copy[$key]).'</button>';
        }
        $blocks['assistant']=self::section('assistant',$copy['assistant'],$copy['assistant_intro'],'compass',
            '<div class="hmt-home-assistant-inner" data-hmt-home-assistant hidden><form class="hmt-home-assistant-form"><label for="hmt-home-question">'
            .esc_html($copy['question']).'</label><div><input id="hmt-home-question" autocomplete="off" type="text" maxlength="1000" required>'
            .'<button type="submit" class="hmt-home-button">'.esc_html($copy['ask']).'</button></div></form>'
            .'<div class="hmt-home-suggestions">'.$questions.'</div></div>');

        $blocks['regions']=self::essay($copy,$settings,'regions','district',self::button($copy['regions_cta'],$hub_link('at-bolgeler')));
        $grid='';
        foreach (array('spring'=>'leaf','summer'=>'compass','autumn'=>'wheat','winter'=>'rosette') as $key=>$icon) {
            $photo=self::editorial_image($settings,$key);
            if ($photo) $grid.=self::card($copy[$key],$copy[$key.'_desc'],$icon,$photo);
        }
        $blocks['seasons']=self::section('seasons',$copy['seasons'],$copy['seasons_intro'],'leaf','<div class="hmt-home-grid hmt-home-grid--four">'.$grid
            .'</div><div class="hmt-home-actions">'.self::button($copy['seasons_cta'],$hub_link('at-mevsimler')).'</div>');
        $blocks['heritage']=self::essay($copy,$settings,'heritage','rosette',self::button($copy['heritage_cta'],$hub_link('at-civilizations')));
        $blocks['about']=self::essay($copy,$settings,'about','crest-gold');
        $add=HMT_IP_Motion_City::business_pages($lang,true)['add']['url']??'';
        $add_id=$add?url_to_postid($add):0;
        if (!$add_id || get_post_status($add_id)!=='publish' || pll_get_post_language($add_id,'slug')!==$lang) $add='';
        $blocks['closing']=self::section('closing',$copy['closing'],$copy['closing_intro'],'join','<div class="hmt-home-actions">'
            .self::button($copy['add'],$add).'</div>');

        $navigation=array();
        foreach(array('discovery'=>'cities','map'=>'map_pick','travel'=>'travel','about'=>'about') as $key=>$label) {
            if(!empty($blocks[$key])&&!in_array($key,$settings['hidden'],true))$navigation['hmt-home-'.$key]=$copy[$label];
        }
        if (!$navigation) $navigation['hmt-home-start']=$copy['cities'];
        ob_start();
        HMT_IP_Motion_City::header('', '', $lang, '', false, array('root'=>$id, 'index_navigation'=>$navigation));
        $header=ob_get_clean();
        if (!in_array('hero',$settings['hidden'],true)) {
            $header=preg_replace('~<div class="hmtmotion__languages"[^>]*>.*?</div>~s','',$header,1);
        }
        ob_start();
        HMT_IP_Motion_City::footer('', $lang, false, array(), '', $id, '', $copy['hero_intro']);
        $footer=ob_get_clean();
        if(function_exists('hmt_footer_bridge_apply')) $footer=hmt_footer_bridge_apply($footer,$lang);
        if ($en) {
            $footer = str_replace('81 PROVINCES. ENDLESS DISCOVERY.',$copy['eyebrow'],$footer);
            $tr_link = 'hreflang="tr" href="';
            $plain = pll_home_url('tr');
            $explicit_tr = add_query_arg('lang','tr',$plain);
            $footer = str_replace($tr_link.esc_url($plain).'"',$tr_link.esc_url($explicit_tr).'"',$footer);
            $header = str_replace($tr_link.esc_url($plain).'"',$tr_link.esc_url($explicit_tr).'"',$header);
        }
        $body='';
        foreach ($settings['order'] as $key) {
            if(!in_array($key,$settings['hidden'],true))$body.=$blocks[$key]??'';
        }
        if(in_array('hero',$settings['hidden'],true))$body='<h1 class="screen-reader-text">'.esc_html($copy['eyebrow']).'</h1>'.$body;
        return '<div id="hmt-home-start" class="hmt-home-page hmt-home-v2 hmtip hmtip--motion">'.$header.$body.$footer.'</div>';
    }

    public static function panel(): void {
        if (!self::staging() || !current_user_can('manage_options') || !class_exists('HMT_Registry')) return;
        $s=self::settings();
        $copy=self::copy();
        echo '<div class="hmt-dc-panel"><h2>Türkiye ana sayfası · TR/EN</h2><p>Yalnızca staging ana sayfaları.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_shared_home_save">';
        wp_nonce_field('hmt_shared_home_save');
        echo '<label>Öne çıkan il <select name="province">';
        foreach(HMT_Registry::catalog()['provinces'] as $key=>$province){
            if(self::city_url($key,'tr')&&self::city_url($key,'en'))echo '<option value="'.esc_attr($key).'" '.selected($s['province'],$key,false).'>'.esc_html($province['tr']??$key).'</option>';
        }
        echo '</select></label><p><label>Bölüm sırası <input class="large-text" name="order" value="'.esc_attr(implode(',',$s['order'])).'"></label></p>';
        foreach(self::ORDER as $key) echo '<label style="margin-right:12px"><input type="checkbox" name="visible[]" value="'.esc_attr($key).'" '.checked(!in_array($key,$s['hidden'],true),true,false).'> '.esc_html($key).'</label>';
        echo '<h3>Görseller · mevcut ortam kütüphanesi adresi</h3>';
        foreach(self::image_slots() as $key){
            echo '<p><label>'.esc_html($key).' <input class="large-text" type="url" name="images['.esc_attr($key).']" value="'.esc_attr($s['images'][$key]??'').'"></label></p>';
        }
        foreach ($copy as $lang=>$fields) {
            echo '<details><summary>'.esc_html(strtoupper($lang)).' ana sayfa metinleri</summary>';
            foreach($fields as $key=>$value)echo '<p><label>'.esc_html($key).' <textarea class="large-text" rows="2" name="copy['.esc_attr($lang).']['.esc_attr($key).']">'.esc_textarea($s['copy'][$lang][$key]??($key==='featured_title'||$key==='featured_intro'?'':$value)).'</textarea></label></p>';
            echo '</details>';
        }
        submit_button('Türkiye ana sayfasını kaydet');
        echo '</form></div>';
    }

    public static function save(): void {
        if (!self::staging() || !current_user_can('manage_options')) wp_die('Yetkisiz işlem.',403);
        check_admin_referer('hmt_shared_home_save');
        $raw=wp_unslash($_POST);
        $province=sanitize_key((string)($raw['province']??''));
        if(!self::city_url($province,'tr')||!self::city_url($province,'en'))$province='zonguldak';
        $order=self::section_order(array_map('trim',explode(',',(string)($raw['order']??''))));
        $hidden=array_values(array_diff(self::ORDER,(array)($raw['visible']??array())));
        $images=$copy=array();
        foreach(self::image_slots() as $key){
            $url=self::local_image((string)($raw['images'][$key]??''));
            if($url)$images[$key]=$url;
        }
        foreach(self::copy() as $lang=>$fields)foreach($fields as $key=>$default){
            $value=sanitize_textarea_field((string)($raw['copy'][$lang][$key]??''));
            if($value!=='' && $value!==$default)$copy[$lang][$key]=$value;
        }
        update_option(self::OPTION,compact('province','order','hidden','images','copy'),false);
        wp_safe_redirect(admin_url('admin.php?page=hmt-design-center'));
        exit;
    }
}

add_action('wp_enqueue_scripts',array('HMT_Shell_Home','assets'),1000);
add_filter('the_content',array('HMT_Shell_Home','content'),2400);
add_filter('body_class',static function($classes){
    if(HMT_Shell_Home::language((int)get_queried_object_id()))$classes[]='hmt-home-active';
    return $classes;
});
add_filter('astra_the_title_enabled',static function($enabled){return HMT_Shell_Home::language((int)get_queried_object_id()) ? false : $enabled;},PHP_INT_MAX);
add_action('hmt_dc_home_panel',array('HMT_Shell_Home','panel'));
add_action('admin_post_hmt_shared_home_save',array('HMT_Shell_Home','save'));
