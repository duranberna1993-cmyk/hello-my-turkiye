<?php
/**
 * Plugin Name: HMT Merkezi Sistem Motoru (Enterprise 81 İl Denizli Standart Master Engine)
 * Description: Denizli ve İzmir referans tasarımını baz alarak 81 ilin tamamı için bilet/konaklama, ulaşım, nesiyle meşhur, interaktif ilgi alanları ve il sayfa ağacını üreten master motor.
 * Version: 9.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =========================================================================
// 1. 81 İL ULUSAL VERİ VE ZENGİN İÇERİK REGİSTRY
// =========================================================================
function hmt_get_cities_registry() {
    return array(
        'denizli' => array(
            'tr' => 'Denizli', 'en' => 'Denizli', 'plaka' => '20', 'bolge_tr' => 'Ege Bölgesi', 'bolge_en' => 'Aegean Region',
            'slogan_tr' => 'Travertenler ve Antik Kentler', 'slogan_en' => 'Travertines and Ancient Cities',
            'havalimani' => 'Denizli Çardak (DNZ)', 'nufus' => '~1 milyon', 'alan' => '11.868 km²', 'unesco' => 'Pamukkale-Hierapolis', 'alan_kodu' => '0258', 'iklim' => 'Ege / İç Anadolu Geçiş',
            'ilceler' => array(
                array('ad' => 'Merkezefendi', 'desc' => 'Denizli merkez, çarşı ve idari merkez.', 'site' => 'https://www.denizli.bel.tr/'),
                array('ad' => 'Pamukkale', 'desc' => 'Travertenler, Hierapolis antik kenti ve termal havuzlar.', 'site' => ''),
                array('ad' => 'Honaz', 'desc' => 'Honaz Dağı, doğa yürüyüşleri ve kış manzaraları.', 'site' => ''),
                array('ad' => 'Buldan', 'desc' => 'El dokuması kilim ve bez üretiminin merkezi.', 'site' => ''),
                array('ad' => 'Acıpayam', 'desc' => 'Yaylaları ve yöresel üretimiyle kırsal Denizli rotası.', 'site' => ''),
                array('ad' => 'Babadağ', 'desc' => 'Babadağ yaylaları ve doğa yürüyüşleri.', 'site' => ''),
                array('ad' => 'Sarayköy', 'desc' => 'Ege kırsalında tarım ve yerel üretim rotası.', 'site' => ''),
                array('ad' => 'Tavas', 'desc' => 'Sakin kırsal yaşam ve doğa yürüyüşleri için bir rota.', 'site' => '')
            ),
            'ilgi_alanlari' => array(
                array('key' => 'pamukkale', 'title' => 'Pamukkale Travertenleri', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/denizli-pamukkale.jpg', 'desc' => 'Kalsiyum taşıyan termal suların kayalardan akmasıyla oluşan beyaz travertenler, Denizli\'nin en tanınmış doğal harikasıdır.', 'map' => 'Pamukkale Travertenleri'),
                array('key' => 'hierapolis', 'title' => 'Hierapolis Antik Kenti', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Hierapolis-·-Antik-Kent.jpg', 'desc' => 'Travertenlerin hemen üstünde yer alan Hierapolis; tiyatrosu, nekropolü ve Apollon Tapınağı kalıntılarıyla UNESCO Dünya Mirası listesindedir.', 'map' => 'Hierapolis Antik Kenti Pamukkale'),
                array('key' => 'laodikeya', 'title' => 'Laodikeya Antik Kenti', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Laodikeya-·-Antik-Kent.jpg', 'desc' => 'Goncalı yakınlarındaki Laodikeya; tiyatrosu ve stadyum kalıntılarıyla Roma dönemi ticaret merkezini gösterir.', 'map' => 'Laodikeya Antik Kenti Denizli'),
                array('key' => 'buldan', 'title' => 'Buldan Dokuma Atölyeleri', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/denizli-Buldan-·-Dokuma.jpg', 'desc' => 'El dokuması kilim, peştemal ve bez ürünleriyle bilinen Buldan\'da atölyeler ve pazarlar yerel üretimi gösterir.', 'map' => 'Buldan Denizli'),
                array('key' => 'karahayit', 'title' => 'Karahayıt Kaplıcaları', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Karahayit-Kaplicalari.jpg', 'desc' => 'Pamukkale\'ye yakın Karahayıt, doğal kaplıca havuzlarıyla bilinir. Sakin bir termal mola için uygundur.', 'map' => 'Karahayıt Denizli'),
                array('key' => 'carsi', 'title' => 'Denizli Çarşısı', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Carsisi.jpg', 'desc' => 'Merkezefendi ve çarşı çevresi, Denizli\'nin gündelik yaşamını ve yerel esnafını gösterir.', 'map' => 'Denizli Çarşısı'),
                array('key' => 'honaz', 'title' => 'Honaz Dağı', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-honaz-dagi.jpg', 'desc' => 'Denizli\'nin en tanınmış dağlarından Honaz, yaz aylarında serin yaylalarıyla bilinir.', 'map' => 'Honaz Dağı Denizli'),
                array('key' => 'babadag', 'title' => 'Babadağ & Yaylalar', 'img' => 'https://images.pexels.com/photos/34246369/pexels-photo-34246369.jpeg', 'desc' => 'Babadağ ilçesindeki yaylalar, yaz aylarında serin havası ve yürüyüş parkurlarıyla bilinir.', 'map' => 'Babadağ Denizli')
            ),
            'lezzetler' => array(
                array('ad' => 'Tandır & Kebap', 'desc' => 'Kuzu tandır ve ızgara kebaplar, Denizli lokantalarında öne çıkan ana yemekler.', 'tag' => 'Ana yemek', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Tandir-Kebap.jpg'),
                array('ad' => 'Köy Kahvaltısı', 'desc' => 'Köy peyniri, bal, reçel ve taze hamur işleriyle hazırlanan, güne başlamanın en keyifli yolu.', 'tag' => 'Kahvaltı', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Koy-Kahvaltisi.jpg'),
                array('ad' => 'Üzüm & Pekmez', 'desc' => 'Bağ bölgelerinden gelen taze üzüm, pekmez ve yöresel kurutulmuş meyveler.', 'tag' => 'Yerel ürün', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Uzum-Pekmez.jpg'),
                array('ad' => 'Pide & Lahmacun', 'desc' => 'Fırından taze çıkan pideler ve lahmacunlar; çarşıda öğle molası için pratik bir seçenek.', 'tag' => 'Hamur işi', 'img' => 'https://hellomyturkiye.com/wp-content/uploads/2026/11/denizli-pide-ve-lahmacun.jpg')
            ),
            'ulasim_detay' => 'Denizli Çardak Havalimanı, şehir merkezine ve Pamukkale\'ye karayoluyla kısa sürede ulaşım sağlar. Otogar ve tren garı bağlantıları aktiftir.'
        ),
        'izmir' => array(
            'tr' => 'İzmir', 'en' => 'Izmir', 'plaka' => '35', 'bolge_tr' => 'Ege Bölgesi', 'bolge_en' => 'Aegean Region',
            'slogan_tr' => 'Ege’nin İncisi ve 8.000 Yıllık Liman Kenti', 'slogan_en' => 'Pearl of the Aegean',
            'havalimani' => 'Adnan Menderes (ADB)', 'nufus' => '4,48 mn', 'alan' => '11.891 km²', 'unesco' => 'Efes · Bergama', 'alan_kodu' => '0232', 'iklim' => 'Akdeniz',
            'ilceler' => array(
                array('ad' => 'Konak', 'desc' => 'Kent merkezi, Saat Kulesi ve Kemeraltı Çarşısı.', 'site' => 'https://www.konak.bel.tr/'),
                array('ad' => 'Karşıyaka', 'desc' => 'Körfezin kuzeyi, vapur ve sahil yürüyüşü.', 'site' => 'https://www.karsiyaka.bel.tr/'),
                array('ad' => 'Bornova', 'desc' => 'Üniversite kampüsü ve tarihi köşkler.', 'site' => 'https://www.bornova.bel.tr/'),
                array('ad' => 'Çeşme', 'desc' => 'Plajlar, Alaçatı taş evleri ve rüzgâr sörfü.', 'site' => 'https://www.cesme.bel.tr/'),
                array('ad' => 'Selçuk', 'desc' => 'Efes Antik Kenti, Meryem Ana ve Şirince köyü.', 'site' => 'https://www.selcuk.bel.tr/'),
                array('ad' => 'Urla', 'desc' => 'Bağ rotası, zeytinyağı ve Karantina Adası.', 'site' => 'https://www.urla.bel.tr/')
            ),
            'ilgi_alanlari' => array(
                array('key' => 'efes', 'title' => 'Efes Antik Kenti', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => 'Selçuk\'taki UNESCO alanı. Celsus Kütüphanesi ve Büyük Tiyatro.', 'map' => 'Efes Antik Kenti'),
                array('key' => 'saat', 'title' => 'Saat Kulesi & Konak', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => '1901\'de tamamlanan 25 metrelik kule ve Konak Meydanı.', 'map' => 'İzmir Saat Kulesi'),
                array('key' => 'kemeralti', 'title' => 'Kemeraltı Çarşısı', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => '17. yüzyıldan bu yana işleyen tarihi kapalı çarşı.', 'map' => 'Kemeraltı Çarşısı'),
                array('key' => 'kordon', 'title' => 'Kordon & Alsancak', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => 'Kıyı yürüyüşü, çim alanlar ve gün batımı manzarası.', 'map' => 'Kordon Alsancak')
            ),
            'lezzetler' => array(
                array('ad' => 'Boyoz & Gevrek', 'desc' => 'İzmir sabahlarının vazgeçilmez lezzet ikilisi.', 'tag' => 'Kahvaltı', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg'),
                array('ad' => 'İzmir Köfte', 'desc' => 'Özel sosu ve patatesiyle fırınlanan geleneksel lezzet.', 'tag' => 'Ana yemek', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg'),
                array('ad' => 'Söğüş & Kumru', 'desc' => 'Kemeraltı\'nın meşhur sakatat söğüşü ve Alsancak kumrusu.', 'tag' => 'Sokak lezzeti', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg'),
                array('ad' => 'Şambali Tatlısı', 'desc' => 'Tarihi tezgahlarda sunulan geleneksel tatlı.', 'tag' => 'Tatlı', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg')
            ),
            'ulasim_detay' => 'Adnan Menderes Havalimanı’ndan İZBAN banliyö treni ile Alsancak yaklaşık 30 dakika sürer. Metro ve vapur ağları aktiftir.'
        ),
        'sivas' => array(
            'tr' => 'Sivas', 'en' => 'Sivas', 'plaka' => '58', 'bolge_tr' => 'İç Anadolu Bölgesi', 'bolge_en' => 'Central Anatolia Region',
            'slogan_tr' => 'Selçuklu Mirası ve Termal Diyarı', 'slogan_en' => 'Seljuk Heritage & Thermal Land',
            'havalimani' => 'Nuri Demirağ (VAS)', 'nufus' => '634 Bin', 'alan' => '28.488 km²', 'unesco' => 'Divriği Ulu Camii', 'alan_kodu' => '0346', 'iklim' => 'Karasal',
            'ilceler' => array(
                array('ad' => 'Merkez', 'desc' => 'Tarihi meydan, medreseler ve idari merkez.', 'site' => 'https://www.sivas.bel.tr/'),
                array('ad' => 'Divriği', 'desc' => 'UNESCO Dünya Mirası Divriği Ulu Camii ve darüşşifası.', 'site' => ''),
                array('ad' => 'Kangal', 'desc' => 'Dünyaca ünlü balıklı kaplıca ve kangal köpekleri.', 'site' => ''),
                array('ad' => 'Şarkışla', 'desc' => 'Aşık Veysel\'in memleketi ve tarım merkezi.', 'site' => '')
            ),
            'ilgi_alanlari' => array(
                array('key' => 'divrigi', 'title' => 'Divriği Ulu Camii', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => 'Taş işçiliğinin zirvesi kabul edilen UNESCO şaheseri.', 'map' => 'Divriği Ulu Camii Sivas'),
                array('key' => 'cifte', 'title' => 'Çifte Minareli Medrese', 'desc' => 'Muhteşem taç kapısı ve ince işçilikli minareleri.', 'map' => 'Çifte Minareli Medrese Sivas'),
                array('key' => 'gokpinar', 'title' => 'Gökpınar Gölü', 'desc' => 'Masmavi berrak sularıyla doğa severlerin uğrak noktası.', 'map' => 'Gökpınar Gölü Sivas')
            ),
            'lezzetler' => array(
                array('ad' => 'Sivas Köftesi', 'desc' => 'Sadece tuz ve kıymadan yapılan tescilli lezzet.', 'tag' => 'Ana yemek', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg'),
                array('ad' => 'Hingel', 'desc' => 'Sivas mantısı olarak bilinen özel hamur işi.', 'tag' => 'Yöresel', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg')
            ),
            'ulasim_detay' => 'Nuri Demirağ Havalimanı ve Yüksek Hızlı Tren (YHT) hatlarıyla ulaşım sağlanır.'
        )
    );
}

// Kayıtlı olmayan iller için akıllı jeneratör
function hmt_get_city_data($slug) {
    $cities = hmt_get_cities_registry();
    if (isset($cities[$slug])) {
        return $cities[$slug];
    }
    $ucfirst = ucfirst($slug);
    return array(
        'tr' => $ucfirst, 'en' => $ucfirst, 'plaka' => '00', 'bolge_tr' => 'Türkiye', 'bolge_en' => 'Turkey',
        'slogan_tr' => $ucfirst . ' Keşif ve Yaşam Rehberi', 'slogan_en' => $ucfirst . ' Travel Guide',
        'havalimani' => 'Bölgesel Havalimanı', 'nufus' => 'Güncel Nüfus', 'alan' => 'İl Alanı', 'unesco' => 'Tarihi Miras', 'alan_kodu' => '0312', 'iklim' => 'Karasal',
        'ilceler' => array(
            array('ad' => 'Merkez', 'desc' => $ucfirst . ' ilçe merkezi ve idari birimler.', 'site' => ''),
            array('ad' => '1. İlçe', 'desc' => 'Yerel tarım ve yaşam alanı.', 'site' => ''),
            array('ad' => '2. İlçe', 'desc' => 'Doğa ve kültür rotası.', 'site' => '')
        ),
        'ilgi_alanlari' => array(
            array('key' => 'merkez', 'title' => $ucfirst . ' Merkezi', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => 'Şehir merkezi ve tarihi sokaklar.', 'map' => $ucfirst . ' Merkez'),
            array('key' => 'doga', 'title' => $ucfirst . ' Doğa Parkı', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg', 'desc' => 'Yemyeşil yaylalar ve yürüyüş yolları.', 'map' => $ucfirst)
        ),
        'lezzetler' => array(
            array('ad' => 'Yöresel Çorba', 'desc' => 'Geleneksel ev usulü çorbalar.', 'tag' => 'Çorba', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg'),
            array('ad' => 'Özel Et Yemeği', 'desc' => 'Yöresel baharatlarla hazırlanan ana yemek.', 'tag' => 'Ana yemek', 'img' => 'https://images.pexels.com/photos/5319469/pexels-photo-5319469.jpeg')
        ),
        'ulasim_detay' => 'Bölgesel havalimanı ve karayolu bağlantılarıyla kolayca ulaşım sağlanabilir.'
    );
}

// =========================================================================
// 2. MASTER SİLO SOY AĞACI MİMARİSİ (DİNAMİK SAYFA AĞACI)
// =========================================================================
function hmt_get_silo_hierarchy() {
    return array(
        'gezi-tatil' => array('tr' => 'Gezi & Tatil', 'en' => 'Travel & Vacation', 'parent' => 'city', 'type' => 'hub', 'children' => array('gezilecek-yerler', 'tatil-planlayici', 'etkinlik-deneyimler', 'deniz-plajlar', 'ulasim', 'restoranlar', 'konaklama', 'alisveris')),
        'gezilecek-yerler' => array('tr' => 'Gezilecek Yerler', 'en' => 'Places to Visit', 'parent' => 'gezi-tatil', 'type' => 'editorial'),
        'tatil-planlayici' => array('tr' => 'Tatil Planlayıcı', 'en' => 'Vacation Planner', 'parent' => 'gezi-tatil', 'type' => 'editorial'),
        'etkinlik-deneyimler' => array('tr' => 'Etkinlik & Deneyimler', 'en' => 'Events & Experiences', 'parent' => 'gezi-tatil', 'type' => 'editorial'),
        'deniz-plajlar' => array('tr' => 'Deniz & Plajlar', 'en' => 'Sea & Beaches', 'parent' => 'gezi-tatil', 'type' => 'editorial'),
        'ulasim' => array('tr' => 'Ulaşım', 'en' => 'Transportation', 'parent' => 'gezi-tatil', 'type' => 'editorial'),
        'restoranlar' => array('tr' => 'Restoranlar', 'en' => 'Restaurants', 'parent' => 'gezi-tatil', 'type' => 'directory'),
        'konaklama' => array('tr' => 'Konaklama', 'en' => 'Accommodation', 'parent' => 'gezi-tatil', 'type' => 'directory'),
        'alisveris' => array('tr' => 'Alışveriş', 'en' => 'Shopping', 'parent' => 'gezi-tatil', 'type' => 'directory'),

        'sehir-yerel-yasam' => array('tr' => 'Şehir & Yerel Yaşam', 'en' => 'City & Local Life', 'parent' => 'city', 'type' => 'hub', 'children' => array('tarih-kultur', 'egitim', 'saglik', 'belediyecilik-projeler', 'ekonomi-osb', 'spor', 'hakkinda')),
        'tarih-kultur' => array('tr' => 'Tarih & Kültür', 'en' => 'History & Culture', 'parent' => 'sehir-yerel-yasam', 'type' => 'editorial'),
        'egitim' => array('tr' => 'Eğitim', 'en' => 'Education', 'parent' => 'sehir-yerel-yasam', 'type' => 'editorial'),
        'belediyecilik-projeler' => array('tr' => 'Belediyecilik & Projeler', 'en' => 'Municipality & Projects', 'parent' => 'sehir-yerel-yasam', 'type' => 'editorial'),
        'ekonomi-osb' => array('tr' => 'Ekonomi & OSB', 'en' => 'Economy & Industrial Zones', 'parent' => 'sehir-yerel-yasam', 'type' => 'directory'),
        'spor' => array('tr' => 'Spor', 'en' => 'Sports', 'parent' => 'sehir-yerel-yasam', 'type' => 'directory'),
        'hakkinda' => array('tr' => 'Hakkında', 'en' => 'About', 'parent' => 'sehir-yerel-yasam', 'type' => 'editorial'),

        'saglik' => array('tr' => 'Sağlık', 'en' => 'Health', 'parent' => 'sehir-yerel-yasam', 'type' => 'hub', 'children' => array('medikal', 'eczaneler', 'ozel-klinikler', 'dis-sagligi', 'psikoloji', 'optikler', 'isitme-cihazlari')),
        'medikal' => array('tr' => 'Medikal', 'en' => 'Medical', 'parent' => 'saglik', 'type' => 'directory'),
        'eczaneler' => array('tr' => 'Eczaneleri', 'en' => 'Pharmacies', 'parent' => 'saglik', 'type' => 'directory'),
        'ozel-klinikler' => array('tr' => 'Özel Klinikler', 'en' => 'Private Clinics', 'parent' => 'saglik', 'type' => 'directory'),
        'dis-sagligi' => array('tr' => 'Diş Sağlığı', 'en' => 'Dental Health', 'parent' => 'saglik', 'type' => 'directory'),
        'psikoloji' => array('tr' => 'Psikoloji', 'en' => 'Psychology', 'parent' => 'saglik', 'type' => 'directory'),
        'optikler' => array('tr' => 'Optikler', 'en' => 'Opticians', 'parent' => 'saglik', 'type' => 'directory'),
        'isitme-cihazlari' => array('tr' => 'İşitme Cihazları', 'en' => 'Hearing Aids', 'parent' => 'saglik', 'type' => 'directory')
    );
}

// =========================================================================
// 3. MASTER İL SAYFASI KISA KODU: [hmt_sehir_sayfasi]
// =========================================================================
add_shortcode('hmt_sehir_sayfasi', 'hmt_render_city_master_template');
function hmt_staging_normalize_city_search($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_search()
        || !(class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null)
        || !class_exists('HMT_Registry')) {
        return;
    }
    $term = $query->get('s');
    if (!is_string($term) || strlen($term) > 80) {
        return;
    }
    $language = $query->get('lang');
    if (!$language && function_exists('pll_current_language')) {
        $language = pll_current_language('slug');
    }
    $language = $language === 'en' ? 'en' : 'tr';
    $fold = static function ($value) {
        return strtolower(remove_accents(strtr(trim($value), array('ı' => 'i', 'İ' => 'I'))));
    };
    $needle = $fold($term);
    foreach (HMT_Registry::catalog()['provinces'] ?? array() as $slug => $province) {
        $label = $province[$language] ?? '';
        if ($label !== '' && $needle === $fold($label) && HMT_Registry::verified_page_id($slug, $language)) {
            $query->set('s', $label);
            return;
        }
    }
}
add_action('pre_get_posts', 'hmt_staging_normalize_city_search', 20);

function hmt_render_city_master_template($atts, $content = null) {
    global $post;
    $slug = isset($post->post_name) ? $post->post_name : 'denizli';
    $c = hmt_get_city_data($slug);
    $lang = (function_exists('pll_current_language') && pll_current_language() === 'en') ? 'en' : 'tr';

    $city_name = $c[$lang];
    $bolge = ($lang === 'en') ? $c['bolge_en'] : $c['bolge_tr'];
    $slogan = ($lang === 'en') ? $c['slogan_en'] : $c['slogan_tr'];
    $tr_url = home_url('/sehirler/' . $slug . '/');
    $en_url = home_url('/en/cities/' . $slug . '/');
    $base_url = ($lang === 'en') ? $en_url : $tr_url;
    $add_biz_url = ($lang === 'en') ? home_url('/en/add-listing/') : home_url('/listeleme-ekle/');
    $hero_img = 'https://hellomyturkiye.com/wp-content/uploads/2026/11/denizli-pamukkale.jpg';
    $hmt_staging = (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null);
    $hmt_search_language = $hmt_staging && $post && function_exists('pll_get_post_language')
        ? pll_get_post_language($post->ID, 'slug') : $lang;
    $hmt_search_url = $hmt_staging ? home_url($hmt_search_language === 'en' ? '/en/' : '/') : 'https://www.google.com/search';
    $hmt_search_label = $hmt_search_language === 'en' ? 'Search Türkiye' : "Türkiye'de ara";
    $hmt_search_root = $hmt_staging && $post ? get_permalink($post->ID) : $base_url;
    if ($hmt_staging && $post && in_array((int) $post->ID, array(7349, 7351, 5180), true)) {
        $hero_img = '';
    }
    if ($post && has_post_thumbnail($post->ID)) {
        $hero_img = get_the_post_thumbnail_url($post->ID, 'full');
    }

    ob_start();
    ?>
    <div class="ht-wrapper">
        <!-- HEADER -->
        <header class="ht-header" id="htMainHeader">
            <div class="ht-header-inner">
                <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/') : home_url('/')); ?>" class="ht-logo">
                    <div class="ht-logo-circle"><span>81</span></div>
                    <div class="ht-logo-text">
                        <div class="ht-logo-row"><span class="ht-logo-hello">HELLO</span><span class="ht-logo-mytr">MY TÜRKİYE</span></div>
                        <span class="ht-logo-sub">81 İL SINIRSIZ KEŞFET</span>
                    </div>
                </a>
                <div class="ht-nav-group">
                    <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/') : home_url('/')); ?>" class="ht-nav-link">Keşfet</a>
                    <a href="#il-rehberi" class="ht-nav-link">Şehirler</a>
                    <a href="#" class="ht-nav-link">Etkinlikler</a>
                    <a href="#" class="ht-nav-link">Güncel fırsatlar</a>
                    <div class="ht-lang-wrapper">
                        <button class="ht-lang-btn" id="deskLangBtn">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zM2.05 12h19.9M12 2.05a15.3 15.3 0 014 9.95 15.3 15.3 0 01-4-9.95 15.3 15.3 0 014-9.95z"></path></svg>
                            <span><?php echo ($lang === 'en') ? 'English' : 'Türkçe'; ?></span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div class="ht-lang-dropdown" id="deskLangDropdown">
                            <a href="<?php echo esc_url($tr_url); ?>" class="ht-lang-option">Türkçe</a>
                            <a href="<?php echo esc_url($en_url); ?>" class="ht-lang-option">English</a>
                        </div>
                    </div>
                    <a href="#" class="ht-account-btn">Hesabım</a>
                </div>
                <div class="ht-mobile-actions">
                    <div class="ht-lang-wrapper">
                        <button class="ht-mobile-globe-btn" id="mobLangBtn" aria-label="Dil Seçimi">
                            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zM2.05 12h19.9M12 2.05a15.3 15.3 0 014 9.95 15.3 15.3 0 01-4-9.95 15.3 15.3 0 014-9.95z"></path></svg>
                        </button>
                        <div class="ht-lang-dropdown" id="mobLangDropdown">
                            <a href="<?php echo esc_url($tr_url); ?>" class="ht-lang-option">Türkçe</a>
                            <a href="<?php echo esc_url($en_url); ?>" class="ht-lang-option">English</a>
                        </div>
                    </div>
                    <button class="ht-mobile-menu-btn" id="menuBtn" aria-label="Menü">
                        <svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                </div>
            </div>
            <div class="ht-mobile-drawer" id="htMobileDrawer">
                <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/') : home_url('/')); ?>" class="ht-mobile-link">Keşfet</a>
                <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/cities/') : home_url('/sehirler/')); ?>" class="ht-mobile-link">Şehirler</a>
                <a href="#" class="ht-mobile-link">Etkinlikler</a>
                <a href="#" class="ht-mobile-link">Güncel fırsatlar</a>
                <a href="#" class="ht-mobile-account-btn">Hesabım</a>
            </div>
        </header>

        <!-- HERO -->
        <section class="ht-hero">
            <div class="ht-hero-overlay" style="<?php if ($hero_img) { ?>background-image:url('<?php echo esc_url($hero_img); ?>')<?php } else { ?>background-image:linear-gradient(145deg,#A3263A,#58182A)<?php } ?>;background-size:cover;background-position:center;"></div>
            <div class="ht-hero-overlay" style="background:linear-gradient(180deg,rgba(15,23,42,0.5) 0%,rgba(15,23,42,0.8) 100%);"></div>
            <div class="ht-hero-fade"></div>
            <div class="ht-hero-content">
                <span class="ht-badge"><?php echo esc_html($slogan); ?></span>
                <h1><?php echo esc_html($city_name); ?>'yi Keşfedin</h1>
                <p><?php echo esc_html($city_name); ?>'nin tarihi dokusundan doğal güzelliklerine, yöresel lezzetlerinden ulaşım ve konaklama seçeneklerine kadar tüm rehber detayları tek yerde.</p>
                <div class="ht-hero-btns">
                    <a href="#gezilecek-yerler" class="ht-btn-hero-primary">Gezilecek Yerler</a>
                    <a href="#ulasim-rehberi" class="ht-btn-hero-secondary">Ulaşım Rehberi</a>
                    <a href="#isletme-ekle" class="ht-btn-hero-secondary">İşletmeni Ekle</a>
                </div>
            </div>
        </section>

        <div class="ht-container">
            <!-- ÖZET KART & KÜNYE -->
            <section class="ht-section" id="il-rehberi">
                <div class="ht-info-card">
                    <div>
                        <div style="font-size:13px;font-weight:800;color:#dc2626;text-transform:uppercase;margin-bottom:6px;">Şehir Rehberi</div>
                        <h2 class="ht-info-title"><?php echo esc_html($slogan); ?>: <?php echo esc_html($city_name); ?></h2>
                        <?php if (!empty(trim(strip_tags($content)))) : ?>
                            <div class="ht-info-text"><?php echo do_shortcode($content); ?></div>
                        <?php else : ?>
                            <p class="ht-info-text"><strong><?php echo esc_html($city_name); ?></strong>, <strong><?php echo esc_html($bolge); ?></strong> bölgesinde yer alan, köklü tarihi, kültürel zenginlikleri ve doğal güzellikleriyle öne çıkan illerimizden biridir.</p>
                            <p class="ht-info-text">Hello My Türkiye rehberi ile <?php echo esc_html($city_name); ?> ilindeki tüm ilçelere, gezilecek yerlere, yöresel lezzetlere ve doğrulanmış işletmelere kolayca ulaşabilirsiniz.</p>
                        <?php endif; ?>
                    </div>
                    <div class="ht-sidebar-box">
                        <div class="ht-sidebar-title">Öne Çıkan Bilgiler</div>
                        <div class="ht-info-list-item"><span class="ht-info-label">Bölge:</span><span class="ht-info-val"><?php echo esc_html($bolge); ?></span></div>
                        <div class="ht-info-list-item"><span class="ht-info-label">Nüfus:</span><span class="ht-info-val"><?php echo esc_html($c['nufus']); ?></span></div>
                        <div class="ht-info-list-item"><span class="ht-info-label">Plaka:</span><span class="ht-info-val"><?php echo esc_html($c['plaka']); ?></span></div>
                        <div class="ht-info-list-item"><span class="ht-info-label">Yüzölçümü:</span><span class="ht-info-val"><?php echo esc_html($c['alan']); ?></span></div>
                        <div class="ht-info-list-item"><span class="ht-info-label">En Yakın Havalimanı:</span><span class="ht-info-val"><?php echo esc_html($c['havalimani']); ?></span></div>
                        <div class="ht-info-list-item"><span class="ht-info-label">UNESCO Mirası:</span><span class="ht-info-val"><?php echo esc_html($c['unesco']); ?></span></div>
                    </div>
                </div>
            </section>

            <!-- İSTATİSTİK BAR -->
            <div class="ht-stats-bar">
                <div class="ht-stat-card"><div class="ht-stat-icon"><svg width="22" height="22" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z"></path></svg></div><div class="ht-stat-num"><?php echo esc_html($c['plaka']); ?></div><div class="ht-stat-label">Plaka Kodu</div></div>
                <div class="ht-stat-card"><div class="ht-stat-icon"><svg width="22" height="22" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 12c3-4 6-4 10 0s7 4 10 0M2 17c3-4 6-4 10 0s7 4 10 0"></path></svg></div><div class="ht-stat-num">UNESCO</div><div class="ht-stat-label">Kültürel Miras</div></div>
                <div class="ht-stat-card"><div class="ht-stat-icon"><svg width="22" height="22" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V10l7-6 7 6v11M9 21v-6h6v6"></path></svg></div><div class="ht-stat-num"><?php echo esc_html(count($c['ilceler'])); ?></div><div class="ht-stat-label">İlçe Sayısı</div></div>
                <div class="ht-stat-card"><div class="ht-stat-icon"><svg width="22" height="22" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 16l20-8-8 16-2-6-6-2z"></path></svg></div><div class="ht-stat-num"><?php echo esc_html($c['alan']); ?></div><div class="ht-stat-label">Yüzölçümü</div></div>
            </div>

            <!-- BİLET & KONAKLAMA WIDGET -->
            <section class="ht-booking-section">
                <div class="ht-booking-tabs">
                    <button class="ht-tab-btn ht-tab-active" data-tab="ucak">Uçak Bileti Ara</button>
                    <button class="ht-tab-btn" data-tab="otel">Otel & Konaklama</button>
                    <button class="ht-tab-btn" data-tab="otobus">Otobüs Bileti</button>
                    <button class="ht-tab-btn" data-tab="tren">Tren & Transfer</button>
                    <button class="ht-tab-btn" data-tab="transfer">Havalimanı Transferi</button>
                </div>
                <div class="ht-booking-pane ht-pane-active" data-pane="ucak">
                    <div class="ht-search-grid">
                        <div class="ht-field-group"><label>Nereden?</label><input type="text" placeholder="Kalkış Şehri veya Havalimanı"></div>
                        <div class="ht-field-group"><label>Nereye?</label><input type="text" value="<?php echo esc_attr($c['havalimani']); ?>"></div>
                        <div class="ht-field-group"><label>Gidiş Tarihi</label><input type="date"></div>
                        <div class="ht-field-group"><label>Dönüş Tarihi</label><input type="date"></div>
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-bilet">Bilet.com'da Uçak Bileti Ara ↗</a>
                    </div>
                </div>
                <div class="ht-booking-pane" data-pane="otel">
                    <div class="ht-search-grid">
                        <div class="ht-field-group"><label>Şehir veya Bölge</label><input type="text" value="<?php echo esc_attr($city_name . ' Merkez'); ?>"></div>
                        <div class="ht-field-group"><label>Giriş Tarihi</label><input type="date"></div>
                        <div class="ht-field-group"><label>Çıkış Tarihi</label><input type="date"></div>
                        <div class="ht-field-group"><label>Kişi Sayısı</label><select><option>1 Kişi</option><option>2 Kişi</option><option>3 Kişi</option><option>4+ Kişi</option></select></div>
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-bilet">Bilet.com'da Otel Ara ↗</a>
                    </div>
                </div>
                <div class="ht-booking-pane" data-pane="otobus">
                    <div class="ht-search-grid">
                        <div class="ht-field-group"><label>Nereden?</label><input type="text" placeholder="Kalkış İl/İlçe"></div>
                        <div class="ht-field-group"><label>Nereye?</label><input type="text" value="<?php echo esc_attr($city_name . ' Otogarı'); ?>"></div>
                        <div class="ht-field-group"><label>Yolculuk Tarihi</label><input type="date"></div>
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-bilet">Bilet.com'da Otobüs Ara ↗</a>
                    </div>
                </div>
                <div class="ht-booking-pane" data-pane="tren">
                    <div class="ht-search-grid">
                        <div class="ht-field-group"><label>Nereden?</label><input type="text" placeholder="Örn. İstanbul, Ankara, İzmir"></div>
                        <div class="ht-field-group"><label>Nereye?</label><input type="text" value="<?php echo esc_attr($city_name . ' Garı'); ?>"></div>
                        <div class="ht-field-group"><label>Gidiş Tarihi</label><input type="date"></div>
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-bilet">Bilet.com'da Tren Ara ↗</a>
                    </div>
                </div>
                <div class="ht-booking-pane" data-pane="transfer">
                    <div class="ht-search-grid">
                        <div class="ht-field-group"><label>Havalimanı</label><input type="text" value="<?php echo esc_attr($c['havalimani']); ?>"></div>
                        <div class="ht-field-group"><label>Gidilecek Yer</label><input type="text" placeholder="Örn. Şehir Merkezi, Otel"></div>
                        <div class="ht-field-group"><label>Transfer Tarihi</label><input type="date"></div>
                        <div class="ht-field-group"><label>Alış Saati</label><select><option>00:00</option><option>08:00</option><option>12:00</option><option>16:00</option><option>20:00</option></select></div>
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-bilet">Bilet.com'da Transfer Ara ↗</a>
                    </div>
                </div>
                <div class="ht-bilet-disclaimer">Bilet.com, mevcut referans bağlantısıyla yeni sekmede açılır. Arama bilgileri otomatik aktarılmadığından bilgilerinizi Bilet.com'da yeniden girmeniz gerekebilir.</div>
            </section>

            <!-- ULAŞIM REHBERİ -->
            <div id="ulasim-rehberi"></div>
            <div class="ht-section-title"><?php echo esc_html($city_name); ?> Ulaşım Rehberi</div>
            <div class="ht-section-subtitle">Havalimanı, otogar, tren garı ve şehir içi ulaşım seçenekleri.</div>
            <div class="ht-transport-grid">
                <div class="ht-transport-card">
                    <div>
                        <div class="ht-transport-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h8m-8 4h8m-8 4h5M4 4h16v16H4z"></path></svg></div>
                        <h3>Havalimanı Ulaşımı</h3>
                        <p><?php echo esc_html($c['havalimani']); ?> üzerinden şehir merkezine Havaş servisleri, taksi veya araç kiralama ile kolayca ulaşabilirsiniz.</p>
                        <div class="ht-transport-lines">
                            <span class="ht-transport-line ht-line-red">Havalimanı</span>
                            <span class="ht-transport-line ht-line-red">Servis</span>
                        </div>
                    </div>
                    <div class="ht-card-actions">
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-action-primary">Uçak Bileti Al →</a>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($c['havalimani']); ?>" target="_blank" rel="noopener noreferrer" class="ht-btn-action-secondary">Yol Tarifi Al</a>
                    </div>
                </div>
                <div class="ht-transport-card">
                    <div>
                        <div class="ht-transport-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17h18M5 17V8a2 2 0 012-2h10a2 2 0 012 2v9M8 13h8"></path></svg></div>
                        <h3>Demiryolu / Gar</h3>
                        <p><?php echo esc_html($city_name); ?> Garı ve tren bağlantıları hakkında güncel sefer saatlerini TCDD üzerinden inceleyebilirsiniz.</p>
                        <div class="ht-transport-lines">
                            <span class="ht-transport-line ht-line-blue">TCDD</span>
                            <span class="ht-transport-line ht-line-blue">Tren</span>
                        </div>
                    </div>
                    <div class="ht-card-actions">
                        <a href="https://www.tcdd.gov.tr/" target="_blank" rel="noopener noreferrer" class="ht-btn-action-primary">Tren Saatleri →</a>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($city_name . ' Garı'); ?>" target="_blank" rel="noopener noreferrer" class="ht-btn-action-secondary">Yol Tarifi Al</a>
                    </div>
                </div>
                <div class="ht-transport-card">
                    <div>
                        <div class="ht-transport-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13l4-8h10l4 8v6H3v-6z"></path></svg></div>
                        <h3>Şehirlerarası Otogar</h3>
                        <p>Türkiye'nin dört bir yanından <?php echo esc_html($city_name); ?> Otogarı'na düzenli otobüs seferleri bulunmaktadır.</p>
                        <div class="ht-transport-lines">
                            <span class="ht-transport-line ht-line-blue">Otobüs</span>
                            <span class="ht-transport-line ht-line-blue">Seferler</span>
                        </div>
                    </div>
                    <div class="ht-card-actions">
                        <a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-btn-action-primary">Otobüs Bileti Al →</a>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($city_name . ' Otogarı'); ?>" target="_blank" rel="noopener noreferrer" class="ht-btn-action-secondary">Yol Tarifi Al</a>
                    </div>
                </div>
                <div class="ht-transport-card">
                    <div>
                        <div class="ht-transport-icon"><svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 18c0-3 4-5 9-5s9 2 9 5M12 13v-3M9 10l3-3 3 3"></path></svg></div>
                        <h3>Şehir İçi Ulaşım</h3>
                        <p>Belediye otobüsleri, dolmuşlar ve taksi hatlarıyla şehir merkezinde ve ilçelerde konforlu ulaşım sağlayabilirsiniz.</p>
                        <div class="ht-transport-lines">
                            <span class="ht-transport-line ht-line-green">Belediye</span>
                            <span class="ht-transport-line ht-line-green">Dolmuş</span>
                        </div>
                    </div>
                    <div class="ht-card-actions">
                        <a href="https://www.google.com/maps/search/<?php echo urlencode($city_name . ' Toplu Taşıma'); ?>" target="_blank" rel="noopener noreferrer" class="ht-btn-action-primary">Hat Bilgileri →</a>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($city_name . ' Merkez'); ?>" target="_blank" rel="noopener noreferrer" class="ht-btn-action-secondary">Yol Tarifi Al</a>
                    </div>
                </div>
            </div>

            <!-- GEZİLECEK YERLER / MAKALELER -->
            <div class="ht-places-container" id="gezilecek-yerler">
                <div class="ht-section-title"><?php echo esc_html($city_name); ?> Rehberi · Gezilecek Yerler & Kültür</div>
                <div class="ht-section-subtitle"><?php echo esc_html($city_name); ?>'nin tarihi yapıları, müzeleri ve doğal güzellikleri.</div>
                
                <div class="ht-article-section">
                    <div class="ht-article-hero" style="<?php if ($hero_img) { ?>background-image:url('<?php echo esc_url($hero_img); ?>')<?php } else { ?>background-image:linear-gradient(145deg,#A3263A,#58182A)<?php } ?>"><span class="ht-article-hero-label"><?php echo esc_html($city_name); ?> · Tarihçe</span></div>
                    <div class="ht-article-body">
                        <h2>Tarihçe ve Kültür</h2>
                        <h3>Antik Dönemden Günümüze <?php echo esc_html($city_name); ?></h3>
                        <p><strong><?php echo esc_html($city_name); ?></strong>, Anadolu'nun köklü medeniyetlerine ev sahipliği yapmış, tarihi kalıntıları ve kültürel birikimiyle öne çıkan bir şehirdir. Antik dönem kalıntılarından Osmanlı dönemi yapılarına kadar pek çok iz barındırır.</p>
                        <p>Bölgenin tarihi dokusu, yerel müzeleri ve ören yerleri her yıl binlerce yerli ve yabancı ziyaretçiyi kendine çekmektedir.</p>
                        <div class="ht-article-tags">
                            <div class="ht-article-tag-item"><span class="ht-article-tag-label">Tarih</span><span class="ht-article-tag-val">Antik & Osmanlı</span></div>
                            <div class="ht-article-tag-item"><span class="ht-article-tag-label">Miras</span><span class="ht-article-tag-val"><?php echo esc_html($c['unesco']); ?></span></div>
                            <div class="ht-article-tag-item"><span class="ht-article-tag-label">Bölge</span><span class="ht-article-tag-val"><?php echo esc_html($bolge); ?></span></div>
                        </div>
                    </div>
                </div>

                <div class="ht-article-section">
                    <div class="ht-article-body">
                        <h2>Şehir Rotası</h2>
                        <h3><?php echo esc_html($city_name); ?> Merkezinde ve İlçelerinde Nezih Rotalar</h3>
                        <p>Şehir merkezindeki tarihi çarşılar, müzeler ve meydanlar keşfe başlamak için en ideal noktalardır. Çevre ilçelerdeki doğa parkları ve antik kentler ise günübirlik geziler için harika alternatifler sunar.</p>
                        <div class="ht-article-flow">
                            <div class="ht-article-flow-item"><span class="ht-article-flow-step">Sabah</span><span class="ht-article-flow-label">Merkez & Müze</span></div>
                            <div class="ht-article-flow-item"><span class="ht-article-flow-step">Öğle</span><span class="ht-article-flow-label">Yöresel Lezzet</span></div>
                            <div class="ht-article-flow-item"><span class="ht-article-flow-step">Öğleden sonra</span><span class="ht-article-flow-label">Ören Yeri / Doğa</span></div>
                            <div class="ht-article-flow-item"><span class="ht-article-flow-step">Akşam</span><span class="ht-article-flow-label">Çarşı Gezisi</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NE YENİR? (YÖRESEL LEZZETLER) -->
            <?php if (!empty($c['lezzetler'])) : ?>
            <div class="ht-food-container" id="ne-yenir">
                <div class="ht-section-title"><?php echo esc_html($city_name); ?>'de Ne Yenir?</div>
                <div class="ht-section-subtitle">Yöresel lezzetler, ana yemekler ve yerel tatlar.</div>
                <div class="ht-food-grid">
                    <?php foreach ($c['lezzetler'] as $lez) : ?>
                    <div class="ht-food-card">
                        <div class="ht-food-img" style="background-image:url('<?php echo esc_url($lez['img']); ?>')"></div>
                        <div class="ht-food-body">
                            <h4><?php echo esc_html($lez['ad']); ?></h4>
                            <p><?php echo esc_html($lez['desc']); ?></p>
                            <span class="ht-food-tag"><?php echo esc_html($lez['tag']); ?></span>
                            <div class="ht-food-region"><?php echo esc_html($city_name); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- GÜNLÜK İHTİYAÇLAR -->
            <div class="ht-needs-container">
                <div class="ht-section-title">Günlük İhtiyaçlar • Ne arıyorsunuz?</div>
                <div class="ht-needs-grid">
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/konaklama.jpg')"><span>Konaklama</span></a>
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-gezilecek-yerler.jpg')"><span>Keşfet</span></a>
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/Denizli-Gastronomi.jpg')"><span>Yeme içme</span></a>
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/ulasim.jpeg')"><span>Ulaşım</span></a>
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/saglik-sigortasi-scaled-1.jpg')"><span>Sağlık</span></a>
                    <a href="#" class="ht-need-card" style="background-image:url('https://hellomyturkiye.com/wp-content/uploads/2026/11/65658fde58ab3c2b6e5132a39fae7cb926-05-26_1779793601597244.webp')"><span>Yaşam ve yatırım</span></a>
                </div>
            </div>

            <!-- DENEYİM REHBERİ -->
            <div class="ht-guide-container">
                <div class="ht-section-title"><?php echo esc_html($city_name); ?> Deneyim Rehberi</div>
                <div class="ht-guide-grid">
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">TARİH & KEŞİF</span><h3>Gezilecek Yerler</h3><p><?php echo esc_html($city_name); ?> genelindeki tarihi ören yerlerini ve doğal güzellikleri keşfedin.</p></div><a href="#gezilecek-yerler" class="ht-guide-link">Rehberi aç →</a></div>
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">LEZZET</span><h3>Ne Yenir?</h3><p>Yöresel mutfağın en özel tatlarını ve popüler esnaf lokantalarını tanıyın.</p></div><a href="#ne-yenir" class="ht-guide-link">Restoranları keşfet →</a></div>
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">KONAKLAMA</span><h3>Nerede Kalınır?</h3><p>Merkez otelleri ve butik tesisler arasından bütçenize uygun seçeneği bulun.</p></div><a href="https://www.bilet.com" target="_blank" rel="noopener noreferrer" class="ht-guide-link">Konaklama rehberi →</a></div>
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">ULAŞIM</span><h3>Ulaşım Rehberi</h3><p>Havalimanı, otogar ve şehir içi toplu taşıma alternatiflerini inceleyin.</p></div><a href="#ulasim-rehberi" class="ht-guide-link">Ulaşım bilgileri →</a></div>
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">DENEYİM</span><h3>Yapılacaklar</h3><p>Şehirde kaçırmamanız gereken aktiviteler ve gezi rotaları.</p></div><a href="#gezilecek-yerler" class="ht-guide-link">Aktiviteleri keşfet →</a></div>
                    <div class="ht-guide-card"><div><span class="ht-guide-tag">KÜLTÜR</span><h3>Tarih ve Kültür</h3><p>Geçmişten günümüze köklü medeniyetlerin izleri.</p></div><a href="#gezilecek-yerler" class="ht-guide-link">Tarih rehberini incele →</a></div>
                </div>
            </div>

            <!-- İŞLETME BANNER -->
            <div class="ht-biz-banner" id="isletme-ekle">
                <div>
                    <h3><?php echo esc_html($city_name); ?>'de İşletmeniz mi Var?</h3>
                    <p>Otelinizi, restoranınızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Bölgenizi keşfeden binlerce ziyaretçiye ulaşın.</p>
                </div>
                <a href="<?php echo esc_url($add_biz_url); ?>" class="ht-btn-add-biz">İşletmeni Ekle →</a>
            </div>
        </div>

        <!-- PROMPT / ARAMA BÖLÜMÜ -->
        <section class="ht-prompt-section">
            <div class="ht-prompt-inner">
                <div class="ht-prompt-card">
                    <h3>Türkiye, sade ve kolay.</h3>
                    <h4>Nereden başlayacağınızı bilmiyor musunuz?</h4>
                    <p>Durumunuzu kendi dilinizde anlatın; Hello My Türkiye bunu doğrulanmış sağlayıcılardan oluşan gerçek bir listeye dönüştürsün.</p>
                    <form class="ht-prompt-search-box" action="<?php echo esc_url($hmt_search_url); ?>"<?php if ($hmt_staging) { ?> id="hmt-site-search" role="search" aria-label="<?php echo esc_attr($hmt_search_label); ?>"<?php } ?> method="get" target="_blank">
                        <input type="text" name="<?php echo $hmt_staging ? 's' : 'q'; ?>"<?php if ($hmt_staging) { ?> aria-label="<?php echo esc_attr($hmt_search_label); ?>" required<?php } ?> placeholder="<?php echo esc_attr($city_name . ' içinde ne aramak istediğinizi yazın...'); ?>" class="ht-prompt-input" required>
                        <button type="submit" class="ht-btn-bilet" style="background:#dc2626;padding:10px 22px;font-size:13px;">Ara</button>
                    </form>
                    <div class="ht-chips-grid">
                        <a href="https://www.google.com/search?q=<?php echo urlencode($city_name . ' gezilecek yerler'); ?>" target="_blank" rel="noopener noreferrer" class="ht-prompt-chip"><?php echo esc_html($city_name); ?> gezilecek yerler.</a>
                        <a href="https://www.google.com/search?q=<?php echo urlencode($city_name . ' ne yenir'); ?>" target="_blank" rel="noopener noreferrer" class="ht-prompt-chip"><?php echo esc_html($city_name); ?> ne yenir?</a>
                        <a href="https://www.google.com/search?q=<?php echo urlencode($city_name . ' otelleri'); ?>" target="_blank" rel="noopener noreferrer" class="ht-prompt-chip"><?php echo esc_html($city_name); ?> otelleri.</a>
                        <a href="https://www.google.com/search?q=<?php echo urlencode($city_name . ' nasıl gidilir'); ?>" target="_blank" rel="noopener noreferrer" class="ht-prompt-chip"><?php echo esc_html($city_name); ?> nasıl gidilir?</a>
                    </div>
                </div>
            </div>
        </section>

        <div class="ht-container">
            <!-- İLGİ ALANINA GÖRE KEŞFET (İNTERAKTİF) -->
            <?php if (!empty($c['ilgi_alanlari'])) : ?>
            <div class="ht-interests-container">
                <div class="ht-section-title">İlgi Alanına Göre Keşfet</div>
                <div class="ht-section-subtitle"><?php echo esc_html($city_name); ?> gezileriniz için öne çıkan noktalar.</div>
                <div class="ht-interests-grid">
                    <?php foreach ($c['ilgi_alanlari'] as $ilg) : ?>
                    <div class="ht-interest-item">
                        <a href="javascript:void(0)" class="ht-interest-card" onclick="openFullDetail(event, '<?php echo esc_attr($ilg['key']); ?>')" style="background-image:url('<?php echo esc_url($ilg['img']); ?>')"><span><?php echo esc_html($ilg['title']); ?></span></a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <script>
            var hmtCityDetails = {
                <?php foreach ($c['ilgi_alanlari'] as $ilg) : ?>
                "<?php echo esc_attr($ilg['key']); ?>": {
                    title: "<?php echo esc_js($ilg['title']); ?>",
                    text: "<?php echo esc_js($ilg['desc']); ?>",
                    actions: '<a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($ilg['map']); ?>" target="_blank" class="ht-btn-map">Yol Tarifi Al</a>'
                },
                <?php endforeach; ?>
            };
            function openFullDetail(event, key) {
                event.preventDefault();
                var card = event.currentTarget;
                var item = card.closest('.ht-interest-item');
                var grid = card.closest('.ht-interests-grid');
                var dataset = hmtCityDetails;
                if (!grid || !dataset[key] || !item) return;
                var wasOpen = item.classList.contains('ht-interest-open');
                grid.querySelectorAll('.ht-interest-item').forEach(function(otherItem) {
                    otherItem.classList.remove('ht-interest-open');
                    var otherCard = otherItem.querySelector('.ht-interest-card');
                    if (otherCard) otherCard.classList.remove('ht-interest-selected');
                });
                if (wasOpen) return;
                var detail = item.querySelector('.ht-interest-detail');
                if (!detail) {
                    detail = document.createElement('div');
                    detail.className = 'ht-interest-detail';
                    detail.innerHTML = '<h3></h3><p></p><div class="ht-detailed-actions"></div>';
                    item.appendChild(detail);
                }
                detail.querySelector('h3').textContent = dataset[key].title;
                detail.querySelector('p').textContent = dataset[key].text;
                detail.querySelector('.ht-detailed-actions').innerHTML = dataset[key].actions || '';
                item.classList.add('ht-interest-open');
                card.classList.add('ht-interest-selected');
            }
            </script>
            <?php endif; ?>

            <!-- FEATURE BANNER -->
            <div class="ht-feature-container">
                <div class="ht-feature" style="<?php if ($hero_img) { ?>background-image:url('<?php echo esc_url($hero_img); ?>')<?php } else { ?>background-image:linear-gradient(145deg,#A3263A,#58182A)<?php } ?>">
                    <div class="ht-feature-content">
                        <span class="ht-badge">KEŞFET</span>
                        <h2><?php echo esc_html($city_name); ?> Keşif Rehberi</h2>
                        <p><?php echo esc_html($city_name); ?>'nin tüm güzelliklerini, tarihi yerlerini ve yerel yaşamını keşfedin.</p>
                        <div class="ht-feature-btns">
                            <a class="ht-btn-hero-primary" href="#gezilecek-yerler">Rehberi Aç →</a>
                            <a class="ht-btn-hero-secondary" href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($city_name); ?>" target="_blank" rel="noopener noreferrer">Yol Tarifi Al</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- İLÇELER GRİDİ (RESMİ SİTE VE YOL TARİFİ) -->
            <?php if (!empty($c['ilceler'])) : ?>
            <div class="ht-section-title"><?php echo esc_html($city_name); ?> İlçelerini Keşfet (<?php echo count($c['ilceler']); ?> İlçe)</div>
            <div class="ht-districts-grid">
                <?php foreach ($c['ilceler'] as $ilce) : 
                    $ilce_ad = is_array($ilce) ? $ilce['ad'] : $ilce;
                    $ilce_desc = is_array($ilce) ? $ilce['desc'] : ($city_name . ' - ' . $ilce . ' bölgesi yerel rehber.');
                    $ilce_site = (is_array($ilce) && !empty($ilce['site'])) ? $ilce['site'] : '';
                ?>
                <div class="ht-district-card">
                    <h4><?php echo esc_html($ilce_ad); ?></h4>
                    <p><?php echo esc_html($ilce_desc); ?></p>
                    <div class="ht-district-links">
                        <?php if (!empty($ilce_site)) : ?>
                        <a href="<?php echo esc_url($ilce_site); ?>" target="_blank" rel="noopener noreferrer" class="ht-dist-site">Resmî Belediye Sitesi →</a>
                        <?php endif; ?>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($city_name . ' ' . $ilce_ad); ?>" target="_blank" rel="noopener noreferrer" class="ht-dist-map">Yol Tarifi Al</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- AD BOX -->
            <div class="ht-ad-container">
                <div class="ht-ad-box">
                    <h3>İşletmen İçin Tanıtım Seçeneklerini Öğren</h3>
                    <p>İşletme rehberine kayıt olmakla ücretli tanıtım seçenekleri farklı işlemlerdir. Reklam, sponsorluk veya iş birliği hakkında bilgi almak için bizimle iletişime geçebilirsiniz.</p>
                    <a class="ht-btn-add-biz" href="<?php echo esc_url($add_biz_url); ?>">Tanıtım ve Reklam Bilgisi →</a>
                </div>
            </div>

            <!-- SİLO LİNKS BÖLÜMÜ -->
            <div class="ht-section-title"><?php echo esc_html('HELLO MY TÜRKİYE ' . mb_strtoupper($city_name) . ' REHBERİ'); ?></div>
            <div class="ht-section-subtitle">Şehir rehberi alt kategorileri, keşif dalları ve kurumsal dizinler.</div>
            <div class="ht-topics-grid">
                <a href="<?php echo esc_url($base_url . $slug . '-gezi-tatil/'); ?>" class="ht-topic-item">Gezi & Tatil</a>
                <a href="<?php echo esc_url($base_url . $slug . '-gezilecek-yerler/'); ?>" class="ht-topic-item">Gezilecek Yerler</a>
                <a href="<?php echo esc_url($base_url . $slug . '-tatil-planlayici/'); ?>" class="ht-topic-item">Tatil Planlayıcı</a>
                <a href="<?php echo esc_url($base_url . $slug . '-etkinlik-deneyimler/'); ?>" class="ht-topic-item">Etkinlikler</a>
                <a href="<?php echo esc_url($base_url . $slug . '-ulasim/'); ?>" class="ht-topic-item">Ulaşım Rehberi</a>
                <a href="<?php echo esc_url($base_url . $slug . '-restoranlar/'); ?>" class="ht-topic-item">Restoranlar</a>
                <a href="<?php echo esc_url($base_url . $slug . '-konaklama/'); ?>" class="ht-topic-item">Konaklama</a>
                <a href="<?php echo esc_url($base_url . $slug . '-alisveris/'); ?>" class="ht-topic-item">Alışveriş</a>
                <a href="<?php echo esc_url($base_url . $slug . '-sehir-yerel-yasam/'); ?>" class="ht-topic-item">Şehir & Yaşam</a>
                <a href="<?php echo esc_url($base_url . $slug . '-tarih-kultur/'); ?>" class="ht-topic-item">Tarih & Kültür</a>
                <a href="<?php echo esc_url($base_url . $slug . '-egitim/'); ?>" class="ht-topic-item">Eğitim</a>
                <a href="<?php echo esc_url($base_url . $slug . '-saglik/'); ?>" class="ht-topic-item">Sağlık</a>
                <a href="<?php echo esc_url($base_url . $slug . '-belediyecilik-projeler/'); ?>" class="ht-topic-item">Belediye</a>
                <a href="<?php echo esc_url($base_url . $slug . '-ekonomi-osb/'); ?>" class="ht-topic-item">Ekonomi & OSB</a>
                <a href="<?php echo esc_url($base_url . $slug . '-spor/'); ?>" class="ht-topic-item">Spor</a>
                <a href="<?php echo esc_url($base_url . $slug . '-hakkinda/'); ?>" class="ht-topic-item">Hakkında</a>
                <a href="<?php echo esc_url($add_biz_url); ?>" class="ht-topic-item">İşletmeni Ekle</a>
            </div>

            <!-- TATİL PLANLAYICI -->
            <div class="ht-plan-container">
                <div class="ht-plan-feature" style="<?php if ($hero_img) { ?>background-image:url('<?php echo esc_url($hero_img); ?>')<?php } else { ?>background-image:linear-gradient(145deg,#A3263A,#58182A)<?php } ?>">
                    <div class="ht-plan-feature-content">
                        <span class="ht-badge">TATİLİNİ KENDİN PLANLA</span>
                        <h2><?php echo esc_html($city_name); ?> Tatil Planlayıcı</h2>
                        <p>Kaç gün kalacağınızı ve neler yapmak istediğinizi belirleyin. <?php echo esc_html($city_name); ?> seyahatinizi en verimli şekilde planlayın.</p>
                        <a class="ht-btn-hero-primary" href="<?php echo esc_url($base_url . $slug . '-tatil-planlayici/'); ?>">Tatil Planını Aç →</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <footer class="ht-footer-cta">
            <div class="ht-footer-inner">
                <div>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div style="width:40px;height:40px;min-width:40px;border:3px solid #dc2626;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#fff;position:relative;">
                            <span style="color:#dc2626;font-weight:800;font-size:15px;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);letter-spacing:-1px;line-height:1;">81</span>
                        </div>
                        <div style="display:flex;align-items:center;gap:5px;white-space:nowrap;">
                            <span style="font-size:17px;font-weight:800;color:#0f172a;text-transform:uppercase;">HELLO</span>
                            <span style="font-size:17px;font-weight:800;color:#dc2626;text-transform:uppercase;">MY TÜRKİYE</span>
                        </div>
                    </div>
                    <p class="ht-footer-desc">İnsanları Türkiye genelindeki doğrulanmış işletmelerle buluşturan ulusal platform.</p>
                    <div class="ht-langs">
                        <a href="<?php echo esc_url($tr_url); ?>" class="ht-lang-tag">Türkçe</a>
                        <a href="<?php echo esc_url($en_url); ?>" class="ht-lang-tag">English</a>
                    </div>
                </div>
                <div>
                    <div class="ht-footer-title">Hızlı Erişim</div>
                    <div class="ht-footer-links">
                        <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/') : home_url('/')); ?>" class="ht-footer-link">Keşfet</a>
                        <a href="<?php echo esc_url($hmt_staging ? $hmt_search_root . '#hmt-site-search' : '#'); ?>" class="ht-footer-link"><?php echo esc_html($hmt_staging ? $hmt_search_label : "Türkiye'de ara"); ?></a>
                        <a href="<?php echo esc_url(($lang === 'en') ? home_url('/en/cities/') : home_url('/sehirler/')); ?>" class="ht-footer-link">Şehirler</a>
                        <a href="#" class="ht-footer-link">Etkinlikler</a>
                        <a href="#" class="ht-footer-link">Güncel fırsatlar</a>
                    </div>
                </div>
                <div>
                    <div class="ht-footer-title">İşletmeler İçin</div>
                    <div class="ht-business-box">
                        <p>İşletmenizi Hello My Türkiye'ye ekleyin ve Türkiye'yi keşfeden ziyaretçilere ulaşın.</p>
                        <div class="ht-business-btns">
                            <a href="<?php echo esc_url($add_biz_url); ?>" class="ht-btn-primary">İşletmeni Ekle</a>
                            <a href="<?php echo esc_url($add_biz_url); ?>" class="ht-btn-outline">İşletme Girişi</a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

        <style>
        html,body{margin:0!important;padding:0!important;width:100%!important;overflow-x:hidden!important;background:#f8f9fa!important}
        .ht-wrapper,.ht-wrapper *,.ht-wrapper a,.ht-wrapper button,.ht-wrapper input,.ht-wrapper select,.ht-wrapper h1,.ht-wrapper h2,.ht-wrapper h3,.ht-wrapper h4,.ht-wrapper h5,.ht-wrapper p,.ht-wrapper span{font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif!important;text-decoration:none!important;box-sizing:border-box;-webkit-font-smoothing:antialiased}
        .ht-wrapper{position:relative;width:100%!important;max-width:100%!important;margin:0 auto!important;background-color:#f8f9fa;padding:0;line-height:1.5;overflow-x:hidden}
        .ht-header{position:fixed!important;top:0!important;left:0!important;right:0!important;z-index:10000!important;background:transparent!important;border-bottom:1px solid rgba(255,255,255,0.15)!important;transition:background 0.3s ease,padding 0.3s ease!important;padding:12px 0!important;width:100%!important}
        .ht-header.ht-scrolled{background:#ffffff!important;border-bottom:1px solid #e2e8f0!important;box-shadow:0 4px 20px rgba(0,0,0,0.05)!important;padding:6px 0!important}
        .ht-header-inner{max-width:1320px;margin:0 auto;padding:0 24px;display:flex;align-items:center;justify-content:space-between;width:100%}
        .ht-logo{display:flex!important;align-items:center!important;gap:12px!important;text-decoration:none!important}
        .ht-logo-circle{width:44px;height:44px;min-width:44px;border:3px solid #dc2626;border-radius:50%;display:flex;align-items:center;justify-content:center;background-color:#ffffff}
        .ht-logo-circle span{font-size:18px;font-weight:800!important;color:#dc2626;line-height:1;letter-spacing:-1px}
        .ht-logo-text{display:flex;flex-direction:column}
        .ht-logo-row{display:flex;align-items:center;gap:6px;white-space:nowrap}
        .ht-logo-hello{font-size:16px;font-weight:800!important;color:#ffffff!important;letter-spacing:-0.3px;text-transform:uppercase;transition:color 0.3s ease}
        .ht-header.ht-scrolled .ht-logo-hello{color:#0f172a!important}
        .ht-logo-mytr{font-size:16px;font-weight:800!important;color:#dc2626!important;letter-spacing:-0.3px;text-transform:uppercase}
        .ht-logo-sub{font-size:10px;font-weight:700!important;color:#e2e8f0!important;letter-spacing:0.5px;text-transform:uppercase;margin-top:2px;transition:color 0.3s ease}
        .ht-header.ht-scrolled .ht-logo-sub{color:#64748b!important}
        .ht-nav-group{display:flex;align-items:center;gap:28px}
        .ht-nav-link{color:#ffffff!important;font-size:15px;font-weight:600!important;transition:color 0.2s ease}
        .ht-header.ht-scrolled .ht-nav-link{color:#1e293b!important}
        .ht-nav-link:hover{color:#dc2626!important}
        .ht-lang-wrapper{position:relative}
        .ht-lang-btn{background:transparent!important;border:none!important;color:#ffffff!important;font-size:14px;font-weight:600!important;display:flex;align-items:center;gap:6px;cursor:pointer;padding:6px 10px}
        .ht-header.ht-scrolled .ht-lang-btn{color:#1e293b!important}
        .ht-lang-dropdown{display:none;position:absolute;top:100%;right:0;margin-top:8px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.12);min-width:130px;overflow:hidden;z-index:1002}
        .ht-lang-dropdown.ht-active{display:block}
        .ht-lang-option{display:block;padding:10px 16px;color:#1e293b!important;font-size:14px;font-weight:600!important}
        .ht-lang-option:hover{background:#f8f9fa;color:#dc2626!important}
        .ht-account-btn{background:#dc2626!important;color:#ffffff!important;padding:10px 22px;border-radius:50px;font-size:14px;font-weight:700!important;box-shadow:0 4px 12px rgba(220,38,38,0.25);transition:background 0.2s ease}
        .ht-account-btn:hover{background:#b91c1c!important}
        .ht-mobile-actions{display:none;align-items:center;gap:12px}
        .ht-mobile-globe-btn,.ht-mobile-menu-btn{background:transparent!important;border:none!important;color:#ffffff!important;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:6px}
        .ht-header.ht-scrolled .ht-mobile-globe-btn,.ht-header.ht-scrolled .ht-mobile-menu-btn{color:#0f172a!important}
        .ht-mobile-drawer{display:none;position:fixed;top:65px;left:0;right:0;background:#ffffff!important;border-bottom:1px solid #e2e8f0;box-shadow:0 10px 30px rgba(0,0,0,0.1);padding:20px 24px;z-index:999;flex-direction:column;gap:12px}
        .ht-mobile-drawer.ht-active{display:flex}
        .ht-mobile-link{color:#0f172a!important;font-size:15px;font-weight:700!important;padding:10px 0;border-bottom:1px solid #f1f5f9}
        .ht-mobile-account-btn{color:#dc2626!important;font-size:15px;font-weight:700!important;padding:10px 0}
        .ht-hero{position:relative;height:720px;display:flex;align-items:center;padding:120px 0 0 0;border-bottom-left-radius:36px;border-bottom-right-radius:36px;color:#ffffff;overflow:hidden;background-color:#0f172a;width:100%!important}
        .ht-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0.4) 0%,rgba(15,23,42,0.8) 100%);z-index:2}
        .ht-hero-fade{position:absolute;bottom:0;left:0;right:0;height:180px;background:linear-gradient(180deg,rgba(248,249,250,0) 0%,rgba(248,249,250,0.8) 60%,#f8f9fa 100%);z-index:3;pointer-events:none}
        .ht-hero-content{position:relative;z-index:4;max-width:1320px;margin:0 auto;padding:0 32px;width:100%;text-align:left!important}
        .ht-badge{display:inline-block;background:rgba(220,38,38,0.3);border:1px solid rgba(239,68,68,0.5);color:#fca5a5!important;padding:6px 18px;border-radius:50px;font-size:13px;font-weight:700!important;margin-bottom:16px}
        .ht-hero h1{font-size:56px;font-weight:800!important;color:#ffffff!important;margin:0 0 16px 0;line-height:1.12;letter-spacing:-1.5px;max-width:880px;text-align:left!important}
        .ht-hero p{font-size:19px;color:#e2e8f0!important;margin-bottom:36px;font-weight:400!important;line-height:1.6;max-width:740px;text-align:left!important}
        .ht-hero-btns{display:flex;gap:12px;flex-wrap:wrap}
        .ht-btn-hero-primary{background:#dc2626;color:#ffffff!important;padding:12px 26px;border-radius:50px;font-size:15px;font-weight:700!important;transition:background 0.2s ease}
        .ht-btn-hero-primary:hover{background:#b91c1c}
        .ht-btn-hero-secondary{background:rgba(255,255,255,0.12);color:#ffffff!important;border:1px solid rgba(255,255,255,0.3);padding:12px 26px;border-radius:50px;font-size:15px;font-weight:700!important;backdrop-filter:blur(4px);transition:background 0.2s ease}
        .ht-btn-hero-secondary:hover{background:rgba(255,255,255,0.22)}
        .ht-container{max-width:1320px;margin:0 auto;padding:0 24px;width:100%}
        .ht-section-title{font-size:26px!important;font-weight:800!important;color:#0f172a!important;letter-spacing:-0.5px;margin-bottom:24px}
        .ht-section-subtitle{font-size:15px;color:#64748b;margin-top:-16px;margin-bottom:24px;font-weight:400}
        .ht-section{margin:-36px auto 56px auto;position:relative;z-index:10}
        .ht-info-card{background:#ffffff;border-radius:24px;padding:44px;border:1px solid #f1f5f9;display:grid;grid-template-columns:2fr 1fr;gap:40px;box-shadow:0 12px 35px rgba(0,0,0,0.06)}
        .ht-info-title{font-size:30px;font-weight:800!important;color:#0f172a!important;margin-bottom:18px}
        .ht-info-text{color:#475569!important;font-size:16px;line-height:1.8;margin-bottom:14px}
        .ht-sidebar-box{background:#fef2f2;border:1px solid #fee2e2;border-radius:20px;padding:28px}
        .ht-sidebar-title{font-weight:800!important;color:#991b1b!important;margin-bottom:18px;font-size:18px;border-bottom:1px solid #fca5a5;padding-bottom:10px}
        .ht-info-list-item{display:flex;justify-content:space-between;font-size:14px;margin-bottom:12px}
        .ht-info-label{color:#dc2626!important;font-weight:700!important}
        .ht-info-val{color:#1e293b!important;font-weight:800!important}
        .ht-stats-bar{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin:0 auto 56px auto}
        .ht-stat-card{background:#ffffff;border-radius:20px;padding:24px;text-align:center;border:1px solid #f1f5f9;box-shadow:0 6px 20px rgba(0,0,0,0.04);transition:transform 0.2s ease}
        .ht-stat-card:hover{transform:translateY(-3px)}
        .ht-stat-icon{width:48px;height:48px;background:#fef2f2;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:22px}
        .ht-stat-num{font-size:26px;font-weight:800!important;color:#dc2626!important;line-height:1}
        .ht-stat-label{font-size:13px;color:#64748b;margin-top:6px;font-weight:600}
        .ht-booking-section{margin:0 auto 56px auto;background:#ffffff;border-radius:24px;border:1px solid #f1f5f9;padding:32px;box-shadow:0 12px 35px rgba(0,0,0,0.05)}
        .ht-booking-tabs{display:flex;gap:10px;border-bottom:1px solid #e2e8f0;padding-bottom:16px;margin-bottom:24px;overflow-x:auto}
        .ht-tab-btn{background:#f8f9fa;border:1px solid #e2e8f0;padding:10px 20px;border-radius:50px;font-size:14px;font-weight:700!important;color:#475569;cursor:pointer;white-space:nowrap;transition:all 0.2s ease}
        .ht-tab-btn.ht-tab-active{background:#dc2626;color:#ffffff;border-color:#dc2626;box-shadow:0 4px 12px rgba(220,38,38,0.25)}
        .ht-booking-pane{display:none}
        .ht-booking-pane.ht-pane-active{display:block}
        .ht-search-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;align-items:flex-end}
        .ht-field-group{display:flex;flex-direction:column;gap:6px}
        .ht-field-group label{font-size:13px;font-weight:700!important;color:#334155}
        .ht-field-group input,.ht-field-group select{padding:12px 16px;border:1px solid #cbd5e1;border-radius:12px;font-size:14px;color:#0f172a;outline:none;background:#fff}
        .ht-field-group input:focus,.ht-field-group select:focus{border-color:#dc2626}
        .ht-btn-bilet{background:#16a34a;color:#ffffff!important;border:none;padding:12px 22px;border-radius:12px;font-size:14px;font-weight:700!important;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;transition:background 0.2s ease;text-align:center}
        .ht-btn-bilet:hover{background:#15803d}
        .ht-bilet-disclaimer{font-size:12px;color:#64748b;margin-top:14px;line-height:1.5;font-weight:400}
        .ht-transport-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin:0 auto 56px auto}
        .ht-transport-card{background:#ffffff;border-radius:20px;padding:26px;border:1px solid #f1f5f9;box-shadow:0 6px 20px rgba(0,0,0,0.04);transition:transform 0.2s ease,box-shadow 0.2s ease;display:flex;flex-direction:column;justify-content:space-between}
        .ht-transport-card:hover{transform:translateY(-4px);box-shadow:0 14px 35px rgba(0,0,0,0.08)}
        .ht-transport-icon{width:52px;height:52px;background:linear-gradient(135deg,#dc2626,#b91c1c);border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:14px}
        .ht-transport-icon svg{color:#fff}
        .ht-transport-card h3{font-size:17px;font-weight:800!important;color:#0f172a;margin-bottom:8px}
        .ht-transport-card p{font-size:13.5px;color:#475569;line-height:1.55;margin-bottom:12px;font-weight:400}
        .ht-transport-lines{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px}
        .ht-transport-line{background:#f1f5f9;color:#1e293b!important;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:700!important;border:1px solid #e2e8f0}
        .ht-transport-line.ht-line-red{background:#fef2f2;color:#dc2626!important;border-color:#fee2e2}
        .ht-transport-line.ht-line-blue{background:#eff6ff;color:#2563eb!important;border-color:#dbeafe}
        .ht-transport-line.ht-line-green{background:#f0fdf4;color:#16a34a!important;border-color:#dcfce7}
        .ht-card-actions{display:flex;flex-direction:column;gap:8px;margin-top:auto}
        .ht-btn-action-primary{background:#dc2626;color:#ffffff!important;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:700!important;text-align:center;transition:background 0.2s ease}
        .ht-btn-action-primary:hover{background:#b91c1c}
        .ht-btn-action-secondary{background:#f1f5f9;color:#0f172a!important;border:1px solid #cbd5e1;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:700!important;text-align:center;transition:background 0.2s ease}
        .ht-btn-action-secondary:hover{background:#e2e8f0}
        .ht-guide-container{margin:0 auto 56px auto}
        .ht-guide-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
        .ht-guide-card{background:#ffffff;border-radius:20px;border:1px solid #f1f5f9;padding:28px;transition:transform 0.2s ease,box-shadow 0.2s ease;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 8px 24px rgba(0,0,0,0.04)}
        .ht-guide-card:hover{transform:translateY(-4px);box-shadow:0 16px 40px rgba(0,0,0,0.08)}
        .ht-guide-tag{font-size:12px;font-weight:800!important;color:#dc2626;text-transform:uppercase;margin-bottom:8px;letter-spacing:0.5px}
        .ht-guide-card h3{font-size:20px;font-weight:800!important;color:#0f172a;margin-bottom:10px}
        .ht-guide-card p{font-size:14px;color:#475569;margin-bottom:18px;line-height:1.6;font-weight:400}
        .ht-guide-link{font-size:14px;font-weight:700!important;color:#dc2626;display:flex;align-items:center;gap:6px}
        .ht-biz-banner{background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);border-radius:24px;padding:44px;color:#ffffff;margin-bottom:56px;display:flex;justify-content:space-between;align-items:center;gap:28px;box-shadow:0 12px 35px rgba(0,0,0,0.08)}
        .ht-biz-banner h3{font-size:26px;font-weight:800!important;margin-bottom:12px;letter-spacing:-0.3px;color:#dc2626!important}
        .ht-biz-banner p{font-size:16px;color:#94a3b8;max-width:620px;line-height:1.6;font-weight:400}
        .ht-btn-add-biz{background:#dc2626;color:#ffffff!important;padding:14px 30px;border-radius:50px;font-size:15px;font-weight:700!important;white-space:nowrap;transition:background 0.2s ease}
        .ht-btn-add-biz:hover{background:#b91c1c}
        .ht-needs-container{margin:0 auto 56px auto}
        .ht-needs-grid{display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:280px;gap:24px}
        .ht-need-card:nth-child(1){grid-column:span 2}
        .ht-need-card:nth-child(2){grid-column:span 1}
        .ht-need-card:nth-child(3){grid-column:span 1}
        .ht-need-card:nth-child(4){grid-column:span 2}
        .ht-need-card:nth-child(5){grid-column:span 1}
        .ht-need-card:nth-child(6){grid-column:span 2}
        .ht-need-card{position:relative;border-radius:28px;overflow:hidden;display:flex;align-items:flex-end;padding:32px;box-shadow:0 12px 35px rgba(0,0,0,0.08);background-size:cover;background-position:center;transition:transform 0.2s ease}
        .ht-need-card:hover{transform:translateY(-3px)}
        .ht-need-card::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0.1) 0%,rgba(15,23,42,0.75) 100%);z-index:1}
        .ht-need-card span{position:relative;z-index:2;color:#ffffff!important;font-size:24px;font-weight:800!important}
        .ht-food-container{margin:0 auto 56px auto}
        .ht-food-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
        .ht-food-card{background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #f1f5f9;box-shadow:0 8px 24px rgba(0,0,0,0.05);transition:transform 0.2s ease,box-shadow 0.2s ease}
        .ht-food-card:hover{transform:translateY(-5px);box-shadow:0 16px 40px rgba(0,0,0,0.1)}
        .ht-food-img{height:180px;background-size:cover;background-position:center}
        .ht-food-body{padding:18px}
        .ht-food-card h4{font-size:16px;font-weight:800!important;color:#0f172a;margin-bottom:6px}
        .ht-food-card p{font-size:13px;color:#64748b;line-height:1.5;font-weight:400;margin-bottom:10px}
        .ht-food-tag{display:inline-block;background:#fef2f2;color:#dc2626!important;font-size:11px;font-weight:700!important;padding:3px 10px;border-radius:6px}
        .ht-food-region{font-size:12px;color:#94a3b8;font-weight:600;margin-top:8px}
        .ht-places-container{margin:0 auto 56px auto}
        .ht-article-section{background:#ffffff;border-radius:24px;border:1px solid #f1f5f9;box-shadow:0 10px 30px rgba(0,0,0,0.06);overflow:hidden;margin-bottom:36px}
        .ht-article-hero{height:240px;background-size:cover;background-position:center;position:relative;overflow:hidden}
        .ht-article-hero::after{content:'';position:absolute;inset:0;z-index:2;background:linear-gradient(180deg,rgba(15,23,42,0.15) 0%,rgba(15,23,42,0.55) 100%)}
        .ht-article-hero-label{position:absolute;bottom:20px;left:28px;z-index:3;color:#fff!important;font-size:13px;font-weight:700!important;letter-spacing:0.5px;text-transform:uppercase;text-shadow:0 2px 8px rgba(0,0,0,0.6)}
        .ht-article-body{padding:36px}
        .ht-article-body h2{font-size:28px;font-weight:800!important;color:#0f172a!important;margin:0 0 6px;letter-spacing:-0.5px;line-height:1.2}
        .ht-article-body h3{font-size:19px;font-weight:800!important;color:#dc2626!important;margin:28px 0 10px;letter-spacing:-0.2px}
        .ht-article-body p{font-size:15.5px;color:#475569!important;line-height:1.8;margin:0 0 16px;font-weight:400}
        .ht-article-tags{display:flex;flex-wrap:wrap;gap:10px;margin:24px 0 0;padding-top:20px;border-top:1px solid #f1f5f9}
        .ht-article-tag-item{background:#f8f9fa;border:1px solid #e2e8f0;border-radius:10px;padding:10px 18px;display:flex;flex-direction:column;gap:2px;min-width:130px}
        .ht-article-tag-label{font-size:11px;font-weight:700!important;color:#dc2626!important;text-transform:uppercase;letter-spacing:0.5px}
        .ht-article-tag-val{font-size:14px;font-weight:700!important;color:#1e293b!important}
        .ht-article-flow{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:24px 0 0;padding-top:20px;border-top:1px solid #f1f5f9}
        .ht-article-flow-item{display:flex;flex-direction:column;gap:4px;text-align:center;padding:14px 10px;background:#f8f9fa;border-radius:12px;border:1px solid #e2e8f0}
        .ht-article-flow-step{font-size:11px;font-weight:700!important;color:#dc2626!important;text-transform:uppercase;letter-spacing:0.5px}
        .ht-article-flow-label{font-size:14px;font-weight:700!important;color:#1e293b!important}
        .ht-prompt-section{width:100%!important;background:#090d16!important;padding:120px 0!important;margin-bottom:56px;position:relative;overflow:hidden}
        .ht-prompt-inner{max-width:1320px;margin:0 auto;padding:0 24px;position:relative;text-align:center;z-index:2}
        .ht-prompt-card h3{font-size:36px;font-weight:800!important;color:#ffffff!important;margin-bottom:10px}
        .ht-prompt-card h4{font-size:18px;font-weight:700!important;color:#fca5a5!important;margin-bottom:16px}
        .ht-prompt-card p{font-size:17px;color:#94a3b8!important;max-width:750px;margin:0 auto 36px auto;line-height:1.6}
        .ht-prompt-search-box{background:rgba(255,255,255,0.06)!important;border:1.5px solid rgba(255,255,255,0.15)!important;padding:6px 8px 6px 28px!important;border-radius:50px!important;display:flex!important;align-items:center!important;max-width:800px!important;margin:0 auto 32px auto!important}
        .ht-prompt-input{border:none!important;outline:none!important;padding:14px 0!important;width:100%!important;font-size:16px!important;color:#ffffff!important;background:transparent!important}
        .ht-prompt-input::placeholder{color:rgba(255,255,255,0.5)!important}
        .ht-chips-grid{display:flex;flex-wrap:wrap;justify-content:center;gap:14px;max-width:950px;margin:0 auto}
        .ht-prompt-chip{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);color:#e2e8f0!important;padding:12px 24px;border-radius:50px;font-size:14px;font-weight:600!important;transition:all 0.2s ease}
        .ht-prompt-chip:hover{background:rgba(220,38,38,0.2);border-color:rgba(220,38,38,0.4)}
        .ht-interests-container{margin:0 auto 64px auto}
        .ht-interests-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;align-items:start}
        .ht-interest-item{min-width:0;display:flex;flex-direction:column;align-self:start;grid-column:span 1}
        .ht-interest-card{position:relative;width:100%;height:140px;border:0;border-radius:14px;overflow:hidden;display:flex;align-items:flex-end;padding:14px;background-color:#1e293b;background-size:cover;background-position:center;transition:all 0.3s cubic-bezier(0.4, 0, 0.2, 1);cursor:pointer;text-align:left;box-shadow:0 6px 18px rgba(0,0,0,0.1)}
        .ht-interest-card::before{content:'';position:absolute;inset:6px;border:1.5px dashed rgba(255,255,255,0.5);border-radius:10px;z-index:2;pointer-events:none}
        .ht-interest-card:hover{transform:translateY(-4px) scale(1.02);box-shadow:0 12px 25px rgba(220,38,38,0.2)}
        .ht-interest-card.ht-interest-selected{outline:2px solid #dc2626;outline-offset:2px}
        .ht-interest-card::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0.1) 0%,rgba(15,23,42,0.85) 100%);z-index:1}
        .ht-interest-card span{position:relative;z-index:3;color:#ffffff!important;font-size:13.5px;font-weight:800!important;line-height:1.2}
        .ht-interest-detail{display:none;padding:16px;background:#ffffff;border-radius:14px;border:1px solid #e2e8f0;box-shadow:0 10px 25px rgba(0,0,0,0.08);margin-top:10px}
        .ht-interest-item.ht-interest-open .ht-interest-detail{display:block}
        .ht-interest-detail h3{font-size:17px;font-weight:800!important;color:#0f172a!important;margin:0 0 8px!important}
        .ht-interest-detail p{font-size:13.5px;line-height:1.65;color:#334155!important;margin:0 0 14px!important}
        .ht-interest-detail .ht-detailed-actions a{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:700!important;background:#dc2626;color:#ffffff!important}
        .ht-feature-container{margin:0 auto 56px auto}
        .ht-feature{position:relative;min-height:420px;display:flex;align-items:flex-end;background:#333 center/cover no-repeat;border-radius:28px;overflow:hidden;box-shadow:0 12px 35px rgba(0,0,0,0.08)}
        .ht-feature::before{content:'';position:absolute;inset:0;background:linear-gradient(0deg,rgba(15,23,42,0.85),rgba(15,23,42,0.02));z-index:1}
        .ht-feature-content{position:relative;z-index:2;padding:40px;color:#fff;max-width:760px}
        .ht-feature h2{color:#ffffff!important;margin:0 0 12px;font-size:clamp(26px,4vw,40px);font-weight:800!important;line-height:1.15}
        .ht-feature p{color:#e2e8f0!important;font-size:16px;line-height:1.7;margin:0 0 20px;max-width:620px}
        .ht-feature-btns{display:flex;gap:12px;flex-wrap:wrap}
        .ht-districts-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:56px}
        .ht-district-card{background:#ffffff;border:1px solid #f1f5f9;border-radius:16px;padding:22px;box-shadow:0 6px 18px rgba(0,0,0,0.03);display:flex;flex-direction:column;justify-content:space-between}
        .ht-district-card h4{font-size:17px;font-weight:800!important;color:#0f172a;margin-bottom:6px}
        .ht-district-card p{font-size:12.5px;color:#64748b;margin-bottom:12px;line-height:1.5}
        .ht-district-links{display:flex;flex-direction:column;gap:6px;margin-top:auto}
        .ht-district-links a{font-size:12.5px;font-weight:700!important}
        .ht-district-links a.ht-dist-site{color:#dc2626}
        .ht-district-links a.ht-dist-map{color:#2563eb}
        .ht-ad-container{margin:0 auto 56px auto}
        .ht-ad-box{border:2px dashed #fca5a5;background:#fef2f2;border-radius:20px;padding:32px;text-align:center;box-shadow:0 6px 22px rgba(0,0,0,0.04)}
        .ht-ad-box h3{color:#0f172a!important;margin:0 0 10px;font-size:24px;font-weight:800!important}
        .ht-ad-box p{color:#475569!important;line-height:1.65;margin:0 0 18px;font-size:15px;max-width:680px;margin-left:auto;margin-right:auto}
        .ht-topics-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:56px}
        .ht-topic-item{background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;font-size:13.5px;font-weight:700!important;color:#334155;text-align:center;display:flex;align-items:center;justify-content:center;gap:6px;transition:all 0.2s ease}
        .ht-topic-item:hover{border-color:#dc2626;color:#dc2626;background:#fef2f2}
        .ht-plan-container{margin:0 auto 56px auto}
        .ht-plan-feature{position:relative;min-height:380px;display:flex;align-items:flex-end;background:#333 center/cover no-repeat;border-radius:28px;overflow:hidden;box-shadow:0 12px 35px rgba(0,0,0,0.08)}
        .ht-plan-feature::before{content:'';position:absolute;inset:0;background:linear-gradient(0deg,rgba(15,23,42,0.82),rgba(15,23,42,0.15));z-index:1}
        .ht-plan-feature-content{position:relative;z-index:2;padding:36px;color:#fff;max-width:760px}
        .ht-plan-feature h2{color:#ffffff!important;margin:0 0 12px;font-size:clamp(26px,4vw,38px);font-weight:800!important}
        .ht-plan-feature p{color:#e2e8f0!important;font-size:16px;line-height:1.7;margin:0 0 20px;max-width:620px}
        .ht-footer-cta{background:#ffffff;color:#0f172a;padding:80px 0;border-top:1px solid #e2e8f0;margin-top:60px;width:100%!important}
        .ht-footer-inner{max-width:1320px;margin:0 auto;padding:0 24px;display:grid;grid-template-columns:1.5fr 1fr 1fr;gap:50px}
        .ht-footer-desc{color:#475569!important;font-size:15px;line-height:1.6;margin-top:18px}
        .ht-langs{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
        .ht-lang-tag{background:#f1f5f9;color:#334155!important;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:700!important}
        .ht-footer-title{font-size:18px;font-weight:800!important;color:#0f172a!important;margin-bottom:18px}
        .ht-footer-links{display:flex;flex-direction:column;gap:12px}
        .ht-footer-link{color:#475569!important;font-size:15px;font-weight:600!important}
        .ht-footer-link:hover{color:#dc2626!important}
        .ht-business-box{background:#fef2f2;border:1px solid #fee2e2;padding:28px;border-radius:20px}
        .ht-business-box p{color:#64748b!important;font-size:14px;margin-bottom:18px}
        .ht-business-btns{display:flex;gap:12px}
        .ht-btn-primary{background:#dc2626!important;color:#ffffff!important;padding:12px 20px;border-radius:10px;font-size:14px;font-weight:700!important}
        .ht-btn-outline{background:transparent!important;border:1px solid #cbd5e1!important;color:#1e293b!important;padding:12px 20px;border-radius:10px;font-size:14px;font-weight:700!important}
        @media(max-width:992px){
            .ht-nav-group{display:none!important}
            .ht-mobile-actions{display:flex!important}
            .ht-hero{height:600px;padding-top:100px}
            .ht-info-card{grid-template-columns:1fr;padding:24px}
            .ht-stats-bar,.ht-transport-grid,.ht-food-grid,.ht-districts-grid{grid-template-columns:repeat(2,1fr)}
            .ht-topics-grid{grid-template-columns:repeat(3,1fr)}
            .ht-footer-inner{grid-template-columns:1fr;gap:32px;padding:0 20px}
        }
        @media(max-width:767px){
            .ht-stats-bar,.ht-transport-grid,.ht-food-grid,.ht-districts-grid,.ht-topics-grid{grid-template-columns:1fr}
        }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var header = document.getElementById('htMainHeader');
            if(header){
                window.addEventListener('scroll',function(){
                    if(window.scrollY>30) header.classList.add('ht-scrolled');
                    else header.classList.remove('ht-scrolled');
                });
            }
            var deskLangBtn = document.getElementById('deskLangBtn'), deskLangDropdown = document.getElementById('deskLangDropdown');
            var mobLangBtn = document.getElementById('mobLangBtn'), mobLangDropdown = document.getElementById('mobLangDropdown');
            if(deskLangBtn && deskLangDropdown){
                deskLangBtn.addEventListener('click',function(e){e.stopPropagation();deskLangDropdown.classList.toggle('ht-active');if(mobLangDropdown)mobLangDropdown.classList.remove('ht-active');});
            }
            if(mobLangBtn && mobLangDropdown){
                mobLangBtn.addEventListener('click',function(e){e.stopPropagation();mobLangDropdown.classList.toggle('ht-active');if(deskLangDropdown)deskLangDropdown.classList.remove('ht-active');});
            }
            var menuBtn = document.getElementById('menuBtn'), drawer = document.getElementById('htMobileDrawer');
            if(menuBtn && drawer){
                menuBtn.addEventListener('click',function(e){e.stopPropagation();drawer.classList.toggle('ht-active');});
            }
            document.addEventListener('click',function(e){
                if(deskLangBtn && !deskLangBtn.contains(e.target) && deskLangDropdown) deskLangDropdown.classList.remove('ht-active');
                if(mobLangBtn && !mobLangBtn.contains(e.target) && mobLangDropdown) mobLangDropdown.classList.remove('ht-active');
                if(menuBtn && !menuBtn.contains(e.target) && drawer && !drawer.contains(e.target)) drawer.classList.remove('ht-active');
            });
            var tabBtns = document.querySelectorAll('.ht-tab-btn'), panes = document.querySelectorAll('.ht-booking-pane');
            tabBtns.forEach(function(btn){
                btn.addEventListener('click',function(){
                    tabBtns.forEach(function(b){b.classList.remove('ht-tab-active')});
                    panes.forEach(function(p){p.classList.remove('ht-pane-active')});
                    btn.classList.add('ht-tab-active');
                    var tab = btn.getAttribute('data-tab');
                    var targetPane = document.querySelector('.ht-booking-pane[data-pane="'+tab+'"]');
                    if(targetPane) targetPane.classList.add('ht-pane-active');
                });
            });
        });
        </script>
    </div>
    <?php
    return ob_get_clean();
}

// =========================================================================
// 4. ALT SAYFA SİLO KISA KODU: [hmt_alt_sayfa]
// =========================================================================
add_shortcode('hmt_alt_sayfa', 'hmt_render_subpage_silo_template');
function hmt_render_subpage_silo_template($atts, $content = null) {
    global $post;
    $cities = hmt_get_cities_registry();
    $silo = hmt_get_silo_hierarchy();
    $lang = (function_exists('pll_current_language') && pll_current_language() === 'en') ? 'en' : 'tr';
    $slug = isset($post->post_name) ? $post->post_name : '';

    $detected_city = '';
    $detected_sub = '';

    foreach ($cities as $c_slug => $c_info) {
        if (strpos($slug, $c_slug . '-') === 0) {
            $detected_city = $c_slug;
            $rem = substr($slug, strlen($c_slug) + 1);
            if (isset($silo[$rem])) { $detected_sub = $rem; }
            break;
        }
    }

    if (!$detected_city || !$detected_sub) { return do_shortcode($content); }

    $c = hmt_get_city_data($detected_city);
    $sub = $silo[$detected_sub];
    $city_name = $c[$lang];
    $sub_title = $sub[$lang];
    $bolge = ($lang === 'en') ? $c['bolge_en'] : $c['bolge_tr'];

    $tr_url = home_url('/sehirler/' . $detected_city . '/' . $slug . '/');
    $en_url = home_url('/en/cities/' . $detected_city . '/' . $slug . '/');
    $city_base_url = ($lang === 'en') ? home_url('/en/cities/' . $detected_city . '/') : home_url('/sehirler/' . $detected_city . '/');
    $add_biz_url = ($lang === 'en') ? home_url('/en/add-listing/') : home_url('/listeleme-ekle/');

    ob_start();
    ?>
    <div class="ht-wrapper" style="padding-top:100px;">
        <div class="ht-container" style="padding:60px 24px;">
            <div class="ht-breadcrumb" style="margin-bottom:20px;font-size:14px;color:#64748b;">
                <a href="<?php echo esc_url($city_base_url); ?>"><?php echo esc_html($city_name); ?></a> › <span><?php echo esc_html($sub_title); ?></span>
            </div>
            <h1 style="font-size:38px;font-weight:800;color:#0f172a;margin-bottom:20px;"><?php echo esc_html($city_name . ' ' . $sub_title); ?></h1>
            <div style="background:#ffffff;border-radius:24px;padding:40px;border:1px solid #f1f5f9;box-shadow:0 10px 30px rgba(0,0,0,0.04);">
                <?php if (!empty(trim(strip_tags($content)))) : ?>
                    <?php echo do_shortcode($content); ?>
                <?php else : ?>
                    <p style="font-size:16px;color:#475569;line-height:1.8;"><strong><?php echo esc_html($city_name); ?></strong> iline ait <strong><?php echo esc_html(mb_strtolower($sub_title)); ?></strong> kategorisindeki tüm detaylar, güncel bilgiler ve doğrulanmış rehber içerikleri bu sayfada yer almaktadır.</p>
                <?php endif; ?>
                <div style="margin-top:30px;">
                    <a href="<?php echo esc_url($city_base_url); ?>" class="ht-btn-hero-primary" style="display:inline-block;">← <?php echo esc_html($city_name); ?> Ana Rehberine Dön</a>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}