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

    public static function banner($lang, $links) {
        $en = $lang === 'en';
        ?>
        <div class="hmtmotion__businessbanner">
            <div>
                <h2><?php echo esc_html($en ? 'Run a business in Zonguldak?' : 'Zonguldak’ta İşletmeniz mi Var?'); ?></h2>
                <p><?php echo esc_html($en
                    ? 'Add your hotel, restaurant, tour company or local service to the Hello My Türkiye guide and reach people planning a visit.'
                    : 'Otelinizi, restoranınızı, tur firmanızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Zonguldak gezisini planlayan ziyaretçiler sizi de bulsun.'); ?></p>
            </div>
            <?php if (isset($links['add'])) : ?>
                <a class="hmtmotion__button" href="<?php echo esc_url($links['add']['url']); ?>">
                    <?php echo esc_html($en ? 'Add your business' : 'İşletmeni Ekle'); ?> <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function districts($lang, $services) {
        $en = $lang === 'en';
        $by_district = array();
        foreach ($services as $service) { $by_district[$service['district']][] = $service; }
        ?>
        <section id="hmtip-district-guide" class="hmtmotion__district-guide" aria-labelledby="hmt-district-title">
            <h2 class="hmtip__sectiontitle" id="hmt-district-title"><?php echo esc_html($en ? 'Explore the districts of Zonguldak' : 'Zonguldak İlçelerini Keşfet'); ?></h2>
            <p><?php echo esc_html($en ? 'Open a district for ideas, directions and official local information.' : 'Bir ilçe seçin, gezmeye nereden başlayacağınızı görün. Yol tarifi ve resmî bağlantı her ilçenin altında.'); ?></p>
            <div class="hmtmotion__district-grid">
            <?php foreach (self::editorial()['districts'] as list($name, $destination, $official, $tr, $english)) : ?>
                <details class="hmtmotion__district-card">
                    <summary><h3><?php echo esc_html($name); ?></h3><span aria-hidden="true"></span></summary>
                    <div class="hmtmotion__district-body">
                        <p><?php echo esc_html($en ? $english : $tr); ?></p>
                        <div>
                            <a class="hmtmotion__button" href="<?php echo esc_url('https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination)); ?>"><?php echo esc_html($en ? 'Get directions' : 'Yol Tarifi Al'); ?></a>
                            <a class="hmtmotion__official" href="<?php echo esc_url($official); ?>"><?php echo esc_html($en ? 'Official website' : 'Resmî Web Sitesi'); ?> <span aria-hidden="true">↗</span></a>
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

    public static function routes($lang, $preview) {
        $en = $lang === 'en';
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
        ?>
        <section id="hmtip-routes" class="hmtmotion__routes" aria-labelledby="hmt-routes-title">
            <h2 class="hmtip__sectiontitle" id="hmt-routes-title"><?php echo esc_html($en ? 'Make a weekend of it' : 'Hafta sonunu Zonguldak’a ayırın'); ?></h2>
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
