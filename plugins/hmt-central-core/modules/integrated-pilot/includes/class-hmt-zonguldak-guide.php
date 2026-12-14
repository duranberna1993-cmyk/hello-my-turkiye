<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Zonguldak_Guide {
    public static function editorial() {
        static $content;
        if ($content === null) { $content = require __DIR__ . '/zonguldak-editorial.php'; }
        return $content;
    }

    public static function needs($lang, $root = 0) {
        $en = $lang === 'en';
        $items = array(
            array('accommodation', '⌂', 'Konaklama', 'Where to stay', 'Gezinize uygun konaklama bölgesini seçin.', 'Choose the right base for your trip.'),
            array('places', '✦', 'Keşfet', 'Explore', 'Müze, mağara ve kıyı rotalarını bulun.', 'Find museums, caves and coastal routes.'),
            array('restaurants', '◒', 'Yeme içme', 'Food & drink', 'Yöresel yemekleri ve restoran rehberini inceleyin.', 'Explore local dishes and the restaurant guide.'),
            array('transport', '⇄', 'Ulaşım', 'Transport', 'Şehre geliş ve ilçe geçişlerini planlayın.', 'Plan your arrival and trips between districts.'),
            array('pharmacies', '+', 'Sağlık', 'Health', 'Eczane, klinik ve diğer sağlık başlıklarına ulaşın.', 'Find pharmacy, clinic and other health information.'),
            array('economy', '↗', 'Yaşam ve yatırım', 'Living & investment', 'İş, üretim ve şehir yaşamını inceleyin.', 'Explore work, industry and local life.'),
        );
        ?>
        <nav class="hmtmotion__needs" aria-labelledby="hmt-needs-title">
            <h2 id="hmt-needs-title"><?php echo esc_html($en ? 'Everyday needs · What are you looking for?' : 'Günlük İhtiyaçlar • Ne arıyorsunuz?'); ?></h2>
            <div class="hmtmotion__needsgrid">
            <?php foreach ($items as list($key, $symbol, $tr, $english, $desc, $desc_en)) : ?>
                <a class="hmtmotion__need" href="<?php echo esc_url($key === 'pharmacies' && $root
                    ? add_query_arg('hmt_konu', 'health', get_permalink($root)) : '#hmtip-topic-' . $key); ?>">
                    <span class="hmtmotion__needicon" aria-hidden="true"><?php echo esc_html($symbol); ?></span>
                    <strong><?php echo esc_html($en ? $english : $tr); ?></strong>
                    <span><?php echo esc_html($en ? $desc_en : $desc); ?></span>
                </a>
            <?php endforeach; ?>
            </div>
        </nav>
        <?php
    }

    public static function banner($lang, $links, $city = 'zonguldak', $prov = array()) {
        $en = $lang === 'en';
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (string) ($prov[$lang] ?? ucfirst($city));
        $loc_suffix = $city === 'zonguldak' ? 'Zonguldak’ta'
            : (function_exists('hmt_tr_locative') ? hmt_tr_locative($city_name, 'da') : $city_name . '’da');
        ?>
        <div class="hmtmotion__businessbanner">
            <div>
                <h2><?php echo esc_html($en ? sprintf('Run a business in %s?', $city_name) : sprintf('%s İşletmeniz mi Var?', $loc_suffix)); ?></h2>
                <p><?php echo esc_html($en
                    ? 'Add your hotel, restaurant, tour company or local service to the Hello My Türkiye guide and reach people planning a visit.'
                    : sprintf('Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. %s gezisini planlayan ziyaretçiler sizi de bulsun.', $city_name)); ?></p>
            </div>
            <?php if (isset($links['add'])) : ?>
                <a class="hmtmotion__button" href="<?php echo esc_url($links['add']['url']); ?>">
                    <?php echo esc_html($en ? 'Add your business' : 'İşletmeni Ekle'); ?> <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function district_topic_copy($topic, $city_name, $en) {
        $topic = sanitize_key((string) $topic);
        $map = array(
            'education' => array(
                'tr_title' => sprintf('%s İlçelerinde Eğitim', $city_name),
                'tr_sub'   => 'İlçelere göre eğitim kurumlarını, okul seçeneklerini ve resmî eğitim başvuru adreslerini keşfedin.',
                'tr_card'  => '%1$s (%2$s) ilçesindeki okul, kurs ve eğitim kurumları için konum yönlendirmesini ve resmî ilçe bilgilerini inceleyin.',
                'en_title' => sprintf('Education in the Districts of %s', $city_name),
                'en_sub'   => 'Explore schools, educational institutions and official application offices across each district.',
                'en_card'  => 'Check official local information and directions for schools, courses and educational institutions in %1$s (%2$s).',
            ),
            'transport' => array(
                'tr_title' => sprintf('%s İlçelerinde Ulaşım', $city_name),
                'tr_sub'   => 'İlçeler arası ulaşım bağlantılarını, terminal noktalarını ve yerel ulaşım bilgilerini inceleyin.',
                'tr_card'  => '%1$s (%2$s) ilçesi için ulaşım yönlendirmesini ve yerel ulaşım bilgilerini inceleyin.',
                'en_title' => sprintf('Transport in the Districts of %s', $city_name),
                'en_sub'   => 'Check inter-district transport links, terminal points and local transit information.',
                'en_card'  => 'Check transit directions and official local transport information for %1$s (%2$s).',
            ),
            'health' => array(
                'tr_title' => sprintf('%s İlçelerinde Sağlık', $city_name),
                'tr_sub'   => 'İlçelere göre sağlık kuruluşlarını, nöbetçi hizmetleri ve resmî sağlık başvuru kanallarını inceleyin.',
                'tr_card'  => '%1$s (%2$s) ilçesindeki sağlık kurumları ve yerel hizmet noktaları için konum ve resmî bilgi bağlantısını kullanın.',
                'en_title' => sprintf('Health Services in the Districts of %s', $city_name),
                'en_sub'   => 'Explore healthcare facilities, on-duty services and official health resources by district.',
                'en_card'  => 'Find directions and official local resources for healthcare services in %1$s (%2$s).',
            ),
            'economy' => array(
                'tr_title' => sprintf('%s İlçelerinde Ekonomi ve İş Yaşamı', $city_name),
                'tr_sub'   => 'İlçelerin üretim alanlarını, ticaret merkezlerini ve yerel ekonomi bilgilerini inceleyin.',
                'tr_card'  => '%1$s (%2$s) ilçesinin yerel ticaret, üretim ve çalışma yaşamına dair resmî bilgileri inceleyin.',
                'en_title' => sprintf('Economy and Work in the Districts of %s', $city_name),
                'en_sub'   => 'Explore production hubs, commercial areas and local economic information by district.',
                'en_card'  => 'Explore official local information on commerce, industry and working life in %1$s (%2$s).',
            ),
            'shopping' => array(
                'tr_title' => sprintf('%s İlçelerinde Alışveriş ve Çarşılar', $city_name),
                'tr_sub'   => 'İlçelerdeki yerel çarşıları, pazarları ve alışveriş noktalarını keşfedin.',
                'tr_card'  => '%1$s (%2$s) ilçesindeki çarşı, pazar ve yerel alışveriş noktaları için yol tarifi ve ilçe bilgilerini görün.',
                'en_title' => sprintf('Shopping and Markets in the Districts of %s', $city_name),
                'en_sub'   => 'Explore local markets, bazaars and shopping areas across each district.',
                'en_card'  => 'Find directions and local information for markets and shopping areas in %1$s (%2$s).',
            ),
            'sports' => array(
                'tr_title' => sprintf('%s İlçelerinde Spor', $city_name),
                'tr_sub'   => 'İlçelere göre spor tesislerini, kulüpleri ve açık alan spor olanaklarını inceleyin.',
                'tr_card'  => '%1$s (%2$s) ilçesindeki spor tesisleri ve etkinlik alanları için konum ve resmî ilçe bilgilerini inceleyin.',
                'en_title' => sprintf('Sports in the Districts of %s', $city_name),
                'en_sub'   => 'Explore sports facilities, clubs and outdoor activity areas by district.',
                'en_card'  => 'Check directions and official local details for sports facilities in %1$s (%2$s).',
            ),
            'municipality' => array(
                'tr_title' => sprintf('%s İlçelerinde Belediyecilik ve Hizmetler', $city_name),
                'tr_sub'   => 'İlçe belediyelerinin resmî iletişim adreslerini, hizmet noktalarını ve başvuru kanallarını görün.',
                'tr_card'  => '%1$s (%2$s) ilçesindeki belediye hizmetleri ve resmî başvuru adresleri için bağlantıları kullanın.',
                'en_title' => sprintf('Municipal Services in the Districts of %s', $city_name),
                'en_sub'   => 'Find official municipal websites, service points and contact channels for each district.',
                'en_card'  => 'Access directions and official municipal service links for %1$s (%2$s).',
            ),
            'about' => array(
                'tr_title' => sprintf('%s İlçelerini Tanıyın', $city_name),
                'tr_sub'   => 'İlçelerin günlük yaşamını, konumunu ve resmî yerel bilgi adreslerini inceleyin.',
                'tr_card'  => '%1$s (%2$s) ilçesinin günlük yaşamı ve resmî yerel bilgileri için konum ve bağlantıları inceleyin.',
                'en_title' => sprintf('Getting to Know the Districts of %s', $city_name),
                'en_sub'   => 'Explore everyday life, locations and official local information for each district.',
                'en_card'  => 'Explore local information and directions for everyday life in %1$s (%2$s).',
            ),
        );
        if (!isset($map[$topic])) {
            return null;
        }
        $row = $map[$topic];
        return array(
            'title' => $en ? $row['en_title'] : $row['tr_title'],
            'sub'   => $en ? $row['en_sub'] : $row['tr_sub'],
            'card'  => $en ? $row['en_card'] : $row['tr_card'],
        );
    }

    public static function districts($lang, $services, $city = 'zonguldak', $prov = array(), $topic = '') {
        $en = $lang === 'en';
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (string) ($prov[$lang] ?? ucfirst($city));
        $home_fields = $topic === '' && $city !== 'zonguldak' ? ($prov['homepage']['local_fields'] ?? []) : [];
        $topic = sanitize_key((string) $topic);
        if (in_array($topic, array('holiday_planner', 'hospital', 'hospitals'), true)) {
            $topic = '';
        }
        $topic_copy = $topic !== '' ? self::district_topic_copy($topic, $city_name, $en) : null;

        $rows = array();
        if ($city === 'zonguldak') {
            foreach (self::editorial()['districts'] as $row) {
                if ($en && ($row[0] ?? '') === 'Merkez') { $row[0] = 'Central district'; }
                $rows[] = array($row[0], $row[1], $row[2], $row[3], $row[4], array());
            }
        } else {
            foreach ((array) ($prov['homepage']['district_details'] ?? array()) as $d) {
                if (!is_array($d) || empty($d['name'])) { continue; }
                $label = $en ? ($d['name_en'] ?? $d['name']) : $d['name'];
                $rows[] = array($label, $d['destination'] ?? ($d['name'] . ', ' . $city_name), $d['official'] ?? '', $d['tr'] ?? '', $d['en'] ?? '', (array) ($d['topics'] ?? array()), $home_fields['district_title_'.md5($d['name'])] ?? $label);
            }
            // A province may have only its district names. Show the real names
            // and directions; never invent a description or an official link.
            if (!$rows) {
                foreach ((array) ($prov['districts'] ?? array()) as $name) {
                    if (!is_string($name) || trim($name) === '') { continue; }
                    $rows[] = array($name, $name . ', ' . $city_name, '', '', '', array());
                }
            }
        }
        if (!$rows) { return; }
        $by_district = array();
        foreach ($services as $service) { $by_district[$service['district']][] = $service; }
        $section_title = $topic_copy ? $topic_copy['title'] : ($en ? sprintf('Explore the districts of %s', $city_name) : sprintf('%s İlçelerini Keşfet', $city_name));
        $section_sub = $topic_copy ? $topic_copy['sub'] : ($en ? 'Open a district for ideas, directions and official local information.' : 'Bir ilçe seçin, gezmeye nereden başlayacağınızı görün. Yol tarifi ve resmî bağlantı her ilçenin altında.');
        ?>
        <?php if ($topic === 'about' && !empty($prov['homepage']['about_districts_merged'])) {
            $section_sub = $prov['homepage']['about_districts_intro'][$lang] ?? $section_sub;
        } ?>
        <section id="hmtip-district-guide" class="hmtmotion__district-guide" aria-labelledby="hmt-district-title">
            <?php if ($topic === 'about' && !empty($prov['homepage']['about_districts_merged'])) : ?>
                <span id="hmta-ilceler" aria-hidden="true"></span>
            <?php endif; ?>
            <h2 class="hmtip__sectiontitle" id="hmt-district-title"><?php echo esc_html($home_fields['districts_title'] ?? $section_title); ?></h2>
            <p><?php echo esc_html($home_fields['districts_sub'] ?? $section_sub); ?></p>
            <div class="hmtmotion__district-grid">
            <?php foreach ($rows as $row) :
                list($name, $destination, $official, $tr, $english, $topic_overrides) = $row;
                $card_desc = '';
                if ($topic !== '' && !empty($topic_overrides[$topic][$en ? 'en' : 'tr'])) {
                    $card_desc = (string) $topic_overrides[$topic][$en ? 'en' : 'tr'];
                } elseif ($topic_copy !== null && $topic !== 'about') {
                    $card_desc = sprintf($topic_copy['card'], $name, $city_name);
                } else {
                    $card_desc = $en ? $english : $tr;
                }
                $official_label = ($topic === 'education')
                    ? ($en ? 'District official site' : 'İlçe Resmî Sitesi')
                    : ($en ? 'Official website' : 'Resmî Web Sitesi');
            ?>
                <details class="hmtmotion__district-card">
                    <summary><h3><?php echo esc_html($row[6] ?? $name); ?></h3><span aria-hidden="true"></span></summary>
                    <div class="hmtmotion__district-body">
                        <p><?php echo esc_html($card_desc); ?></p>
                        <div>
                            <a class="hmtmotion__button" href="<?php echo esc_url($topic === 'shopping' && !empty($topic_overrides['shopping']['map_url'])
                                ? $topic_overrides['shopping']['map_url']
                                : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination)); ?>"><?php echo esc_html($en ? 'Get directions' : 'Yol Tarifi Al'); ?></a>
                            <?php if ($official !== '') : ?><a class="hmtmotion__official" href="<?php echo esc_url($official); ?>"><?php echo esc_html($official_label); ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
                        </div>
                        <?php if (isset($by_district[$name])) : ?>
                            <ul>
                            <?php foreach ($by_district[$name] as $service) : ?>
                                <li><a href="<?php echo esc_url($service['url']); ?>"><?php echo esc_html($service['title']); ?></a></li>
                            <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    public static function routes($lang, $preview, $city = 'zonguldak', $prov = array()) {
        $en = $lang === 'en';
        $city_name = $city === 'zonguldak' ? 'Zonguldak' : (string) ($prov[$lang] ?? ucfirst($city));
        if ($city === 'zonguldak') {
            $routes = array(
                array('1 gün · Zonguldak merkez', '1 day · Central Zonguldak',
                    'Sabah Maden Müzesi’yle başlayın. Öğleden sonra Fener Mahallesi ve liman manzarasına zaman ayırın. Aracınız varsa ve ziyaret saatleri uygunsa Gökgöl Mağarası’nı ayrı bir durak olarak ekleyin.',
                    'Start at the Mining Museum, then spend the afternoon around Fener and the harbour viewpoints. If you have a car and the opening hours work, add Gökgöl Cave as a separate stop.',
                    'Zonguldak Maden Müzesi, Zonguldak'),
                array('2 gün · Ereğli ve Filyos', '2 days · Ereğli and Filyos',
                    'İlk günü Karadeniz Ereğli’nin sahiline, müzesine ve Cehennemağzı Mağaraları’na ayırın. İkinci gün rotayı Çaycuma’ya çevirip Filyos kıyısı ile Tios antik yerleşimini birlikte planlayın. Konaklama seçerken iki günün ulaşımını ayrı ayrı düşünün.',
                    'Spend day one on the Ereğli waterfront, the museum and Cehennemağzı Caves. On day two, head towards Çaycuma for the Filyos coast and ancient Tios. Think through the travel for each day before choosing a base.',
                    'Karadeniz Ereğli Müzesi, Zonguldak'),
            );
        } else {
            $routes = array();
            foreach ((array) ($prov['homepage']['routes'] ?? array()) as $r) {
                if (!is_array($r) || empty($r['title_'.$lang])) { continue; }
                $routes[] = array($r['title_tr'] ?? '', $r['title_en'] ?? '', $r['tr'] ?? '', $r['en'] ?? '', $r['destination'] ?? $city_name);
            }
        }
        if (!$routes) { return; }
        if (!$en) {
            $destination_name = function_exists('hmt_tr_locative')
                ? hmt_tr_locative($city_name, 'a')
                : $city_name . '’' . (preg_match('/[eiöü][^aıoueiöü]*$/iu', $city_name) ? 'ye' : 'ya');
        }
        ?>
        <section id="hmtip-routes" class="hmtmotion__routes" aria-labelledby="hmt-routes-title">
            <?php if ($city === 'zonguldak') { ?>
            <h2 class="hmtip__sectiontitle" id="hmt-routes-title"><?php echo esc_html($en ? 'Make a weekend of it' : sprintf('Hafta sonunu %s’a ayırın', $city_name)); ?></h2>
            <?php } else { ?>
            <h2 class="hmtip__sectiontitle" id="hmt-routes-title"><?php echo esc_html($prov['homepage']['local_fields']['routes_heading'] ?? ($en ? 'Weekend itineraries in '.$city_name : sprintf('Hafta sonunu %s ayırın', $destination_name))); ?></h2>
            <?php } ?>
            <div class="hmtmotion__district-grid">
                <?php foreach ($routes as list($title, $title_en, $tr, $english, $destination)) : ?>
                    <article class="hmtip__profilecard hmtmotion__story">
                        <h3><?php echo esc_html($en ? $title_en : $title); ?></h3>
                        <p><?php echo esc_html($en ? $english : $tr); ?></p>
                        <p><a class="hmtmotion__official" href="<?php echo esc_url('https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination)); ?>"><?php echo esc_html($en ? 'Directions to the first stop' : 'İlk durağa yol tarifi'); ?> ↗</a></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($preview || apply_filters('hmt_ip_zonguldak_bilet_tracking_verified', false)) : ?>
                <p class="hmtmotion__partner">
                    <span><?php echo esc_html($en ? 'Affiliate link' : 'Ortaklık bağlantısı'); ?></span>
                    <a class="hmtmotion__official" rel="sponsored nofollow" href="<?php echo esc_url('https://www.bilet.com/?referrer=B69AC2F93'); ?>"><?php echo esc_html($en ? 'Check transport tickets on Bilet.com' : 'Bilet.com’da ulaşım bileti ara'); ?> ↗</a>
                </p>
            <?php endif; ?>
        </section>
        <?php
    }

    public static function topic_details($data, $lang) {
        $en = $lang === 'en';
        $plain = wp_strip_all_tags(html_entity_decode((string) ($data['content'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        if (trim($plain) === '') { return; }
        echo '<details class="hmtmotion__topic-details"><summary>'
            . esc_html($en ? 'Read guide' : 'Rehberi oku') . '</summary>';
        foreach (preg_split('/\R\s*\R/u', $plain) ?: array() as $paragraph) {
            if (trim($paragraph) !== '') { echo '<p>' . esc_html(trim($paragraph)) . '</p>'; }
        }
        $sources = array_filter((array) ($data['sources'] ?? array()), 'is_string');
        if ($sources) {
            echo '<ul aria-label="' . esc_attr($en ? 'Sources' : 'Kaynaklar') . '">';
            foreach ($sources as $url) {
                $label = wp_parse_url($url, PHP_URL_HOST);
                $href = esc_url($url, array('https'));
                if ($label && $href) { echo '<li><a href="' . $href . '">' . esc_html($label) . '</a></li>'; }
            }
            echo '</ul>';
        }
        echo '</details>';
    }

    public static function sources($lang) {
        $en = $lang === 'en';
        echo '<aside class="hmtmotion__credits"><h2>' . esc_html($en ? 'Guide sources' : 'Rehberin kaynakları') . '</h2><ul>';
        foreach (self::editorial()['sources'] as $url => $labels) {
            echo '<li><a href="' . esc_url($url) . '">' . esc_html($labels[$en ? 1 : 0]) . '</a></li>';
        }
        echo '</ul></aside>';
    }
}
