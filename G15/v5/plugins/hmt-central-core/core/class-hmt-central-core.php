<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_Central_Core {
    const CONTRACT_VERSION = '1.0';
    private static $modules = array();

    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        do_action('hmt_core_register_modules', __CLASS__);
        self::register_module('central_core', array(
            'name' => 'HMT Central Core',
            'version' => HMT_CENTRAL_CORE_VERSION,
            'description' => 'Shared province/topic/language contracts, module registry and event channel.',
            'dependencies' => array(),
            'status' => 'active',
        ));
        do_action('hmt_core_ready', self::CONTRACT_VERSION);
    }

    /**
     * The physical staging installation can be served by either configured address.
     * Check the installation identity before using request data to narrow the host.
     */
    public static function staging_base_path(): ?string {
        if (!defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest') {
            return null;
        }
        $home = rtrim((string) get_option('home'), '/');
        $site = rtrim((string) get_option('siteurl'), '/');
        $addresses = array(
            'https://hellomyturkiye.com/hmt-test' => array('hellomyturkiye.com', '/hmt-test'),
            'https://staging.hellomyturkiye.com' => array('staging.hellomyturkiye.com', ''),
        );
        if ($home !== $site || !isset($addresses[$home])) {
            return null;
        }
        list($host, $path) = $addresses[$home];
        $request_host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($request_host === '' && defined('WP_CLI') && WP_CLI) {
            return $path;
        }
        return $request_host === $host ? $path : null;
    }

    public static function staging_base_url(): ?string {
        return self::staging_base_path() === null ? null : rtrim((string) get_option('home'), '/');
    }

    public static function staging_origin(): ?string {
        $path = self::staging_base_path();
        if ($path === null) {
            return null;
        }
        $url = rtrim((string) get_option('home'), '/');
        return substr($url, 0, strlen($url) - strlen($path));
    }

    public static function provinces() {
        $rows = array(
            array('slug'=>'adana','name'=>'Adana','name_en'=>'Adana'), array('slug'=>'adiyaman','name'=>'Adıyaman','name_en'=>'Adıyaman'),
            array('slug'=>'afyonkarahisar','name'=>'Afyonkarahisar','name_en'=>'Afyonkarahisar'), array('slug'=>'agri','name'=>'Ağrı','name_en'=>'Ağrı'),
            array('slug'=>'amasya','name'=>'Amasya','name_en'=>'Amasya'), array('slug'=>'ankara','name'=>'Ankara','name_en'=>'Ankara'),
            array('slug'=>'antalya','name'=>'Antalya','name_en'=>'Antalya'), array('slug'=>'artvin','name'=>'Artvin','name_en'=>'Artvin'),
            array('slug'=>'aydin','name'=>'Aydın','name_en'=>'Aydın'), array('slug'=>'balikesir','name'=>'Balıkesir','name_en'=>'Balıkesir'),
            array('slug'=>'bilecik','name'=>'Bilecik','name_en'=>'Bilecik'), array('slug'=>'bingol','name'=>'Bingöl','name_en'=>'Bingöl'),
            array('slug'=>'bitlis','name'=>'Bitlis','name_en'=>'Bitlis'), array('slug'=>'bolu','name'=>'Bolu','name_en'=>'Bolu'),
            array('slug'=>'burdur','name'=>'Burdur','name_en'=>'Burdur'), array('slug'=>'bursa','name'=>'Bursa','name_en'=>'Bursa'),
            array('slug'=>'canakkale','name'=>'Çanakkale','name_en'=>'Çanakkale'), array('slug'=>'cankiri','name'=>'Çankırı','name_en'=>'Çankırı'),
            array('slug'=>'corum','name'=>'Çorum','name_en'=>'Çorum'), array('slug'=>'denizli','name'=>'Denizli','name_en'=>'Denizli'),
            array('slug'=>'diyarbakir','name'=>'Diyarbakır','name_en'=>'Diyarbakır'), array('slug'=>'duzce','name'=>'Düzce','name_en'=>'Düzce'),
            array('slug'=>'edirne','name'=>'Edirne','name_en'=>'Edirne'), array('slug'=>'elazig','name'=>'Elazığ','name_en'=>'Elazığ'),
            array('slug'=>'erzincan','name'=>'Erzincan','name_en'=>'Erzincan'), array('slug'=>'erzurum','name'=>'Erzurum','name_en'=>'Erzurum'),
            array('slug'=>'eskisehir','name'=>'Eskişehir','name_en'=>'Eskişehir'), array('slug'=>'gaziantep','name'=>'Gaziantep','name_en'=>'Gaziantep'),
            array('slug'=>'giresun','name'=>'Giresun','name_en'=>'Giresun'), array('slug'=>'gumushane','name'=>'Gümüşhane','name_en'=>'Gümüşhane'),
            array('slug'=>'hakkari','name'=>'Hakkâri','name_en'=>'Hakkari'), array('slug'=>'hatay','name'=>'Hatay','name_en'=>'Hatay'),
            array('slug'=>'igdir','name'=>'Iğdır','name_en'=>'Igdir'), array('slug'=>'isparta','name'=>'Isparta','name_en'=>'Isparta'),
            array('slug'=>'istanbul','name'=>'İstanbul','name_en'=>'Istanbul'), array('slug'=>'izmir','name'=>'İzmir','name_en'=>'Izmir'),
            array('slug'=>'kahramanmaras','name'=>'Kahramanmaraş','name_en'=>'Kahramanmaras'), array('slug'=>'karabuk','name'=>'Karabük','name_en'=>'Karabuk'),
            array('slug'=>'karaman','name'=>'Karaman','name_en'=>'Karaman'), array('slug'=>'kars','name'=>'Kars','name_en'=>'Kars'),
            array('slug'=>'kastamonu','name'=>'Kastamonu','name_en'=>'Kastamonu'), array('slug'=>'kayseri','name'=>'Kayseri','name_en'=>'Kayseri'),
            array('slug'=>'kirikkale','name'=>'Kırıkkale','name_en'=>'Kirikkale'), array('slug'=>'kirklareli','name'=>'Kırklareli','name_en'=>'Kirklareli'),
            array('slug'=>'kirsehir','name'=>'Kırşehir','name_en'=>'Kirsehir'), array('slug'=>'kocaeli','name'=>'Kocaeli','name_en'=>'Kocaeli'),
            array('slug'=>'konya','name'=>'Konya','name_en'=>'Konya'), array('slug'=>'kutahya','name'=>'Kütahya','name_en'=>'Kutahya'),
            array('slug'=>'malatya','name'=>'Malatya','name_en'=>'Malatya'), array('slug'=>'manisa','name'=>'Manisa','name_en'=>'Manisa'),
            array('slug'=>'mardin','name'=>'Mardin','name_en'=>'Mardin'), array('slug'=>'mersin','name'=>'Mersin','name_en'=>'Mersin'),
            array('slug'=>'mugla','name'=>'Muğla','name_en'=>'Mugla'), array('slug'=>'mus','name'=>'Muş','name_en'=>'Mus'),
            array('slug'=>'nevsehir','name'=>'Nevşehir','name_en'=>'Nevsehir'), array('slug'=>'nigde','name'=>'Niğde','name_en'=>'Nigde'),
            array('slug'=>'ordu','name'=>'Ordu','name_en'=>'Ordu'), array('slug'=>'rize','name'=>'Rize','name_en'=>'Rize'),
            array('slug'=>'sakarya','name'=>'Sakarya','name_en'=>'Sakarya'), array('slug'=>'samsun','name'=>'Samsun','name_en'=>'Samsun'),
            array('slug'=>'siirt','name'=>'Siirt','name_en'=>'Siirt'), array('slug'=>'sinop','name'=>'Sinop','name_en'=>'Sinop'),
            array('slug'=>'sivas','name'=>'Sivas','name_en'=>'Sivas'), array('slug'=>'tekirdag','name'=>'Tekirdağ','name_en'=>'Tekirdag'),
            array('slug'=>'tokat','name'=>'Tokat','name_en'=>'Tokat'), array('slug'=>'trabzon','name'=>'Trabzon','name_en'=>'Trabzon'),
            array('slug'=>'tunceli','name'=>'Tunceli','name_en'=>'Tunceli'), array('slug'=>'sanliurfa','name'=>'Şanlıurfa','name_en'=>'Sanliurfa'),
            array('slug'=>'usak','name'=>'Uşak','name_en'=>'Usak'), array('slug'=>'van','name'=>'Van','name_en'=>'Van'),
            array('slug'=>'yalova','name'=>'Yalova','name_en'=>'Yalova'), array('slug'=>'yozgat','name'=>'Yozgat','name_en'=>'Yozgat'),
            array('slug'=>'zonguldak','name'=>'Zonguldak','name_en'=>'Zonguldak'), array('slug'=>'ardahan','name'=>'Ardahan','name_en'=>'Ardahan'),
            array('slug'=>'batman','name'=>'Batman','name_en'=>'Batman'), array('slug'=>'bayburt','name'=>'Bayburt','name_en'=>'Bayburt'),
            array('slug'=>'kilis','name'=>'Kilis','name_en'=>'Kilis'), array('slug'=>'osmaniye','name'=>'Osmaniye','name_en'=>'Osmaniye'),
            array('slug'=>'sirnak','name'=>'Şırnak','name_en'=>'Sirnak'), array('slug'=>'aksaray','name'=>'Aksaray','name_en'=>'Aksaray'),
            array('slug'=>'karaman','name'=>'Karaman','name_en'=>'Karaman'), array('slug'=>'kirikkale','name'=>'Kırıkkale','name_en'=>'Kirikkale'),
            array('slug'=>'bartin','name'=>'Bartın','name_en'=>'Bartin'), array('slug'=>'igdir','name'=>'Iğdır','name_en'=>'Igdir'),
            array('slug'=>'yalova','name'=>'Yalova','name_en'=>'Yalova'), array('slug'=>'duzce','name'=>'Düzce','name_en'=>'Duzce'),
        );
        // Deduplicate and key by stable slug; retain a deterministic 81-city contract.
        $catalog = array();
        foreach ($rows as $row) { $catalog[$row['slug']] = $row; }
        $catalog = apply_filters('hmt_core_province_catalog', $catalog);
        return is_array($catalog) ? $catalog : array();
    }

    public static function topics() {
        $definitions = array(
            array('key'=>'places','tr'=>'Gezilecek Yerler','en'=>'Places to Visit'),
            array('key'=>'holiday_planner','tr'=>'Tatil Planlayıcı','en'=>'Holiday Planner'),
            array('key'=>'events','tr'=>'Etkinlik & Deneyimler','en'=>'Events & Experiences'),
            array('key'=>'restaurants','tr'=>'Restoranlar','en'=>'Restaurants'),
            array('key'=>'accommodation','tr'=>'Konaklama','en'=>'Accommodation'),
            array('key'=>'beaches','tr'=>'Deniz & Plajlar','en'=>'Beaches'),
            array('key'=>'transport','tr'=>'Ulaşım','en'=>'Transport'),
            array('key'=>'history','tr'=>'Tarih & Kültür','en'=>'History & Culture'),
            array('key'=>'shopping','tr'=>'Alışveriş','en'=>'Shopping'),
            array('key'=>'education','tr'=>'Eğitim','en'=>'Education'),
            array('key'=>'health','tr'=>'Sağlık','en'=>'Health'),
            array('key'=>'medical','tr'=>'Medikal','en'=>'Medical'),
            array('key'=>'pharmacies','tr'=>'Eczaneler','en'=>'Pharmacies'),
            array('key'=>'private_clinics','tr'=>'Özel Klinikler','en'=>'Private Clinics'),
            array('key'=>'dentistry','tr'=>'Diş Sağlığı','en'=>'Dental Health'),
            array('key'=>'psychology','tr'=>'Psikoloji','en'=>'Psychology'),
            array('key'=>'opticians','tr'=>'Optikler','en'=>'Opticians'),
            array('key'=>'hearing_aids','tr'=>'İşitme Cihazları','en'=>'Hearing Aids'),
            array('key'=>'economy','tr'=>'Ekonomi & OSB','en'=>'Economy & Industry'),
            array('key'=>'municipality','tr'=>'Belediyecilik & Projeler','en'=>'Municipality & Projects'),
            array('key'=>'sports','tr'=>'Spor','en'=>'Sports'),
            array('key'=>'about','tr'=>'Hakkında','en'=>'About the City'),
        );
        $topics = apply_filters('hmt_core_topic_catalog', $definitions);
        return is_array($topics) ? $topics : array();
    }

    public static function province($slug) {
        $slug = sanitize_title((string) $slug);
        $catalog = self::provinces();
        return isset($catalog[$slug]) ? $catalog[$slug] : null;
    }

    public static function topic($key) {
        $key = sanitize_key((string) $key);
        foreach (self::topics() as $topic) {
            if (isset($topic['key']) && sanitize_key($topic['key']) === $key) { return $topic; }
        }
        return null;
    }

    public static function normalize_context($city, $topic, $lang, $status) {
        $city = sanitize_title((string) $city);
        $topic = sanitize_key((string) $topic);
        $lang = in_array($lang, array('tr', 'en'), true) ? $lang : '';
        $allowed_statuses = array('draft','pending','approved','verified','missing','published_unverified');
        $status = in_array($status, $allowed_statuses, true) ? $status : '';
        if (!self::province($city) || !self::topic($topic) || $lang === '') { return new WP_Error('hmt_invalid_context', 'Invalid HMT province, topic or language.'); }
        return array('city'=>$city, 'topic'=>$topic, 'lang'=>$lang, 'status'=>$status, 'contract_version'=>self::CONTRACT_VERSION);
    }

    public static function emit($event_name, $payload = array(), $version = '1.0') {
        $event_name = sanitize_key((string) $event_name);
        if ($event_name === '' || !is_array($payload)) { return false; }
        $event = array('name'=>$event_name, 'version'=>sanitize_text_field((string) $version), 'payload'=>$payload, 'occurred_at'=>gmdate('c'));
        do_action('hmt_core_event', $event);
        do_action('hmt_core_event_' . $event_name, $event);
        return $event;
    }

    public static function register_module($id, $details) {
        $id = sanitize_key((string) $id);
        if ($id === '' || !is_array($details)) { return false; }
        self::$modules[$id] = array(
            'id'=>$id, 'name'=>sanitize_text_field(isset($details['name']) ? $details['name'] : $id),
            'version'=>sanitize_text_field(isset($details['version']) ? $details['version'] : 'unknown'),
            'description'=>sanitize_text_field(isset($details['description']) ? $details['description'] : ''),
            'dependencies'=>isset($details['dependencies']) && is_array($details['dependencies']) ? array_map('sanitize_key', $details['dependencies']) : array(),
            'status'=>sanitize_key(isset($details['status']) ? $details['status'] : 'registered'),
        );
        do_action('hmt_core_module_registered', self::$modules[$id]);
        return true;
    }

    public static function modules() { return self::$modules; }
    public static function bridge_adapter() { return new HMT_Core_Bridge_Adapter(); }
    public static function can_manage() { return current_user_can('manage_options'); }

    public static function admin_menu() {
        add_management_page('HMT Central Core', 'HMT Central Core', 'manage_options', 'hmt-central-core', array(__CLASS__, 'render_admin'));
    }

    public static function render_admin() {
        if (!self::can_manage()) { return; }
        $provinces = self::provinces(); $topics = self::topics();
        $checks = array(
            'Central Bridge' => function_exists('hmt_bridge'),
            'Directorist' => post_type_exists('at_biz_dir') && taxonomy_exists('at_biz_dir-location'),
            'Polylang' => function_exists('pll_current_language'),
        );
        echo '<div class="wrap"><h1>Hello My Türkiye · Central Core</h1>';
        echo '<p>Ortak sözleşme: <code>' . esc_html(self::CONTRACT_VERSION) . '</code> · İl kataloğu: <strong>' . esc_html((string) count($provinces)) . '</strong> · Konu kataloğu: <strong>' . esc_html((string) count($topics)) . '</strong> · Dil: <strong>TR / EN</strong></p>';
        echo '<p>Bu ekran il/konu kataloğunu ve modül bağlantılarını gösterir. Sayfaları veya içerikleri taramaz ve değiştirmez.</p>';
        echo '<h2>Modüller</h2><table class="widefat striped"><thead><tr><th>Modül</th><th>Sürüm</th><th>Durum</th><th>Bağımlılıklar</th></tr></thead><tbody>';
        foreach (self::$modules as $module) {
            echo '<tr><td><strong>' . esc_html($module['name']) . '</strong><br><small>' . esc_html($module['description']) . '</small></td><td>' . esc_html($module['version']) . '</td><td>' . esc_html($module['status']) . '</td><td>' . esc_html($module['dependencies'] ? implode(', ', $module['dependencies']) : '—') . '</td></tr>';
        }
        if (!self::$modules) { echo '<tr><td colspan="4">Kayıtlı modül yok.</td></tr>'; }
        echo '</tbody></table><h2>Bağlantı kontrolleri</h2><ul>';
        foreach ($checks as $name=>$ready) { echo '<li>' . esc_html($name) . ': <strong>' . esc_html($ready ? 'Bağlı' : 'Bulunamadı') . '</strong></li>'; }
        echo '</ul><p>Core 6.436 WordPress sayfasını her istekte taramaz. Modüller <code>hmt_core_ready</code>, <code>hmt_core_module_registered</code> ve <code>hmt_core_event</code> sözleşmeleriyle bağlanır.</p></div>';
    }
}
