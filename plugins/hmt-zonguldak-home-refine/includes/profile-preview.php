<?php
if (!defined('ABSPATH')) exit;
function hmth_profile_html(){
$uploads = wp_get_upload_dir();
$base = esc_url(trailingslashit($uploads['baseurl']));
return <<<HMT_PROFILE_HTML
<section id="hmtip-profile" class="hmtip__profile hmth-home-profile" aria-labelledby="hmth-profile-title">
<div class="hmth-profile-intro"><span class="hmth-profile-decor" aria-hidden="true"></span><h2 id="hmth-profile-title" class="hmtip__sectiontitle hmth-profile-title">Şehri tanıyın</h2><p class="hmtmotion__lead">Batı Karadeniz’de bulunan Zonguldak sekiz ilçeden oluşur: Merkez, Alaplı, Çaycuma, Devrek, Gökçebey, Karadeniz Ereğli, Kilimli ve Kozlu.</p></div>
<div class="hmth-stories"><article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--wave" id="hmth-story-wave">
   <figure class="hmth-story-photo"><img src="{$base}2026/11/hmt-zonguldak-yesil-kiyi-pexels-33144855-scaled.jpg" alt="Zonguldak Karadeniz kıyısı, ormanlık tepeler ve deniz" loading="lazy" decoding="async"><span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>
   <div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">Coğrafya ve doğa</span><h3>Karadeniz kıyısından orman yollarına</h3>
   <p>Zonguldak, Batı Karadeniz'in en belirgin özelliğini taşır: denizle dağın neredeyse iç içe geçtiği dar bir kıyı şeridi. Dağlar kıyıya paralel uzanır ve yamaçlar kısa mesafede hızla yükselir. Bu yüzden şehirde düz arazi azdır, manzara ise neredeyse her sokaktan görünür.</p><p>İklim ılıman ve nemlidir. Yıl boyunca yağış alınması, ormanları yeşil ve akarsuları diri tutar. Kayın, meşe, gürgen ve kestane gibi geniş yapraklı ağaçlar iç kesimlerin yamaçlarını kaplar. Yazın serinleten deniz esintisi, kışın yağış ve sis bu coğrafyanın değişmeyen karakteridir.</p><p>Kireçtaşı yapısı, yağmur suyunun kayacı yüzyıllar içinde eritmesiyle mağaraların oluşmasına zemin hazırlamıştır. Gökgöl ve Cehennemağzı gibi yer altı oluşumları bu doğal sürecin ürünüdür. İlin iki önemli akarsuyu olan <strong>Filyos</strong> ve <strong>Alaplı</strong>, iç kesimlerden süzülen suları Karadeniz'e taşır. Vadileri boyunca bahçeler, tarım alanları ve küçük yerleşimler şekillenmiştir.</p></div></article><article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--mining" id="hmth-story-mining">
   <figure class="hmth-story-photo"><img src="{$base}2026/11/hmt-zonguldak-kara-elmas-komur-pexels-10117133.jpg" alt="Taşkömürünün doğal yapısını gösteren madencilik temalı fotoğraf, temsili" loading="lazy" decoding="async"><span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>
   <div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">Tarih</span><h3>Limanın, madenin ve kıyı kentlerinin hikâyesi</h3>
   <p>Zonguldak'ın hafızası kömürden çok daha eskiye uzanır. Bugünkü Karadeniz Ereğli'nin yerinde, Megaralıların kurduğu <strong>Herakleia Pontike</strong> yükselmişti. Kent adını mitolojik kahraman Herakles'ten almıştı; efsaneye göre Herakles, yeraltı dünyasının bekçisi Kerberos'u bu bölgedeki bir mağaradan dünyaya çıkarmıştı.</p><p>Filyos Çayı'nın denize ulaştığı yerde ise <strong>Tios</strong> (Tieion) antik kenti kurulmuştu. Bu iki yerleşim, bölgenin eski çağlarda Karadeniz ticaretinin ve denizciliğinin bir parçası olduğunu gösterir. Roma ve Bizans dönemlerinden sonra bölge, Osmanlı yönetiminin sınırları içinde varlığını sürdürdü.</p><p>Asıl kırılma <strong>1829</strong>'da yaşandı: Uzun Mehmet'in taşkömürünü bulması, küçük bir kıyı yerleşimini Osmanlı'nın enerji havzasına dönüştürdü. Üretimin düzenlenmesi için çıkarılan <strong>1867 tarihli Dilaver Paşa Nizamnamesi</strong>, havzada kömür çıkarımını hukuki bir çerçeveye oturtan önemli bir adım olarak anılır. Zonguldak, <strong>1 Nisan 1924</strong>'te il statüsü kazandı. Böylece madencilikle büyüyen yerleşim, Cumhuriyet'in idari haritasında kendi adıyla yer aldı.</p></div></article><article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--food" id="hmth-story-food">
   <figure class="hmth-story-photo"><img src="{$base}2026/11/hmt-zonguldak-yerel-mutfak-balik-pazari-pexels.jpg" alt="Türkiye balık pazarında taze balık tezgâhı, yöresel mutfak için temsilî görsel" loading="lazy" decoding="async"><span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>
   <div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">Gastronomi</span><h3>Zonguldak sofrasında ne aranır?</h3>
   <p>Zonguldak mutfağı, Karadeniz'in ortak sofra kültürünü kendi yerel imzalarıyla birleştirir. <strong>Uğmaç çorbası</strong> bu imzaların başında gelir: hamur esaslı, doyurucu ve soğuk havalarda ev sofralarının vazgeçilmezidir. Bu tür yemekler, bölgenin yağışlı ve serin iklimiyle uyumlu bir mutfak anlayışını yansıtır.</p><p>Geleneksel lezzetler tarafında <strong>malay</strong>, mısır unundan yapılan ve üzerine pekmez ile ceviz gezdirilerek sunulan yöresel tatlardan biridir. İç kesimlerdeki ormanlardan elde edilen <strong>kestane balı</strong> ise koyu rengi ve kendine has aromasıyla yerel üretimin dikkat çeken ürünlerindendir. Devrek'in çıtır dokusuyla tanınan <strong>Devrek simidi</strong> de bölge ismini mutfak kültürüne taşıyan bir lezzettir.</p><p>Kıyı balıkçılığı, şehrin mutfağını denizle bağlar. Hamsi, istavrit ve palamut gibi balıklar mevsimine göre sofralara gelir; balığın ne zaman ve nasıl tüketileceği de yerel alışkanlıklarla şekillenir. Mısır unu, sebze ve fındık da Karadeniz mutfağının ortak malzemeleri olarak yemek kültüründe yerini korur.</p></div></article><article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--factory" id="hmth-story-factory">
   <figure class="hmth-story-photo"><img src="{$base}2026/11/hmt-zonguldak-liman-pexels-37291535.jpg" alt="Zonguldak limanı, Karadeniz kıyısı ve yamaçlara yayılan kent yapıları" loading="lazy" decoding="async"><span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>
   <div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">Ekonomi ve üretim</span><h3>Taşkömüründen limana, çarşıdan sanayiye</h3>
   <p>Zonguldak ekonomisinin omurgasını uzun yıllardır <strong>taşkömürü</strong> oluşturur. Türkiye Taşkömürü Kurumu (TTK) havzanın ana işletmecisidir ve madencilik, şehrin hem ekonomik hem toplumsal kimliğinin merkezindedir. Havzanın tarihi, Türkiye'nin sanayileşme öyküsüyle iç içe geçmiştir.</p><p>Karadeniz Ereğli'deki <strong>Erdemir</strong> demir-çelik tesisleri, ilin sanayi tabanını güçlendiren bir diğer büyük unsurdur. Kıyı boyunca uzanan enerji ve sanayi tesisleri, şehrin ekonomik yapısını çeşitlendirir. Filyos bölgesinde ise <strong>Filyos Limanı</strong> ve enerji yatırımları, ilin geleceğe dönük ekonomik gündemini belirler.</p><p>Sanayinin yanında tarım da yerel hayatın parçasıdır. Kıyı ve vadilerde <strong>fındık</strong> başlıca ürünlerden biridir; mısır, sebze ve hayvancılık iç kesimlerde geçim kaynağı olmayı sürdürür. Balıkçılık da kıyı yerleşimlerinde küçük ölçekli ama köklü bir faaliyettir.</p></div></article><article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--city" id="hmth-story-city">
   <figure class="hmth-story-photo"><img src="{$base}2026/11/hmt-zonguldak-ulasim-gercek-20081438.jpg" alt="Zonguldak şehir merkezindeki sokaklar ve günlük kent yaşamı" loading="lazy" decoding="async"><span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>
   <div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">Şehirde yaşam</span><h3>Zonguldak’ta kalmak, dolaşmak ve günlük işleri görmek</h3>
   <p>Zonguldak'ta yaşam, <strong>eğimli kıyı yerleşiminin</strong> ritmine göre akar. Evler yamaçlara tırmanır, merdivenli sokaklar denize iner ve şehrin bir köşesinden diğerine bakmak çoğu zaman yukarıdan aşağıya bakmak demektir. Bu yapı, şehre hem fotoğraflık bir silüet hem de kendine özgü bir gündelik tempo kazandırır.</p><p>Madencilik geçmişi, toplumsal dokuyu da şekillendirmiştir. <strong>Madenci dayanışma kültürü</strong>, komşuluk bağlarında, esnafla ilişkilerde ve zor zamanlarda birbirine destek olma alışkanlığında hissedilir. Ocakların tehlikesiyle büyüyen bu dayanışma, şehrin en güçlü ortak değerlerinden biridir.</p><p><strong>Bülent Ecevit Üniversitesi</strong>, genç nüfusuyla şehre canlılık katar; kafeler, kitabevleri ve kültürel etkinlikler bu dinamizmden beslenir. Ulaşım ağırlıklı olarak karayoluna dayanır; şehir kıyı boyunca dar bir koridora yayıldığından konaklama tercihi de ziyaretin amacına ve kalınmak istenen bölgenin doğasına göre şekillenir. Kısacası Zonguldak, hızlı geçilecek değil, biraz zaman ayırıp tanınacak bir şehirdir.</p></div></article></div></section>
HMT_PROFILE_HTML;
}

/** Preserve the Core's English copy and attach the existing Turkish profile's media and layout. */
function hmth_profile_en($profile) {
    $media = array(
        'wave' => array('Geography and nature', 'Wooded hills on Zonguldak’s Black Sea coast'),
        'mining' => array('History', 'Illustrative photograph of hard coal'),
        'food' => array('Gastronomy', 'Illustrative photograph of a fish stall in Türkiye'),
        'factory' => array('Economy and industry', 'Zonguldak harbour and hillside neighbourhoods'),
        'city' => array('Life in the city', 'Streets and daily life in central Zonguldak'),
    );
    $tr = hmth_profile_html();
    $stories = '';
    foreach ($media as $key => $labels) {
        $story = hmth_find($tr, 'article', 'id="hmth-story-'.preg_quote($key,'~').'"');
        if (!$story || !preg_match('~<figure class="hmth-story-photo">.*?</figure>~s', $story['text'], $figure)) return false;
        $article = '~<article class="hmtip__profilecard hmtmotion__story">\s*<span class="hmtmotion__story-label">'
            .preg_quote($labels[0],'~').'</span>(.*?)</article>~s';
        if (preg_match_all($article, $profile, $copy) !== 1) return false;
        $photo = preg_replace('~\balt="[^"]*"~', 'alt="'.esc_attr($labels[1]).'"', $figure[0], 1);
        $stories .= '<article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--'.$key.'" id="hmth-story-'.$key.'">'
            .$photo.'<div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">'.esc_html($labels[0]).'</span>'
            .$copy[1][0].'</div></article>';
    }
    if (!preg_match('~<h2 class="hmtip__sectiontitle">([^<]+)</h2>\s*<p class="hmtmotion__lead">([^<]+)</p>~s', $profile, $intro)) return false;
    $lead_en = 'Located on the Western Black Sea coast, Zonguldak comprises eight districts: Central district (Merkez), Alaplı, Çaycuma, Devrek, Gökçebey, Karadeniz Ereğli, Kilimli and Kozlu.';
    return '<section id="hmtip-profile" class="hmtip__profile hmth-home-profile" aria-labelledby="hmth-profile-title">'
        .'<div class="hmth-profile-intro"><span class="hmth-profile-decor" aria-hidden="true"></span>'
        .'<h2 id="hmth-profile-title" class="hmtip__sectiontitle hmth-profile-title">'.$intro[1].'</h2>'
        .'<p class="hmtmotion__lead">'.esc_html($lead_en).'</p></div><div class="hmth-stories">'.$stories.'</div></section>';
}

/**
 * Shared_guide 5-story illustrated profile renderer using province registry data & city media.
 */
function hmth_profile_shared($city, $lang, $prov, $raw_profile = '') {
    $en = $lang === 'en';
    $city_name = $prov[$lang] ?? ucfirst($city);
    $districts = (array) ($prov['districts'] ?? array());
    $hp = (array) ($prov['homepage'] ?? array());
    $prof = (array) ($prov['profile'][$lang] ?? array());
    $lead = (string) ($hp['facts']['districts']['text'][$lang] ?? '');
    if ($lead === '' && $districts) {
        $lead_districts = $en
            ? array_map(static function ($d) { return $d === 'Merkez' ? 'Central district' : $d; }, $districts)
            : $districts;
        $lead = $en
            ? ($city_name . ' comprises ' . count($lead_districts) . ' districts: ' . implode(', ', $lead_districts) . '.')
            : ($city_name . ' ' . count($lead_districts) . ' ilçeden oluşur: ' . implode(', ', $lead_districts) . '.');
    }
    if ($lead === '') {
        $lead = (string) ($hp['intro'][$lang] ?? '');
    }
    $cover = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, 'home') : '';
    $story_headings = (array) ($hp['story_headings'][$lang] ?? array());
    $cards_spec = array(
        'wave' => array('geography', $en ? 'Geography and nature' : 'Coğrafya ve doğa', $story_headings['geography'] ?? ($en ? ($city_name . ' landscape and nature') : ($city_name . ' doğası ve kıyıları')), 'places'),
        'mining' => array('history', $en ? 'History' : 'Tarih', $story_headings['history'] ?? ($en ? ($city_name . ' historical heritage') : ($city_name . ' tarihî mirası')), 'history'),
        'food' => array('gastronomy', $en ? 'Gastronomy' : 'Gastronomi', $story_headings['gastronomy'] ?? ($en ? ($city_name . ' local cuisine') : ($city_name . ' yöresel mutfağı')), 'restaurants'),
        'factory' => array('economy', $en ? 'Economy and industry' : 'Ekonomi ve üretim', $story_headings['economy'] ?? ($en ? ($city_name . ' economy and crafts') : ($city_name . ' ekonomisi ve üretimi')), 'economy'),
        'city' => array('life', $en ? 'Life in the city' : 'Şehirde yaşam', $story_headings['life'] ?? ($en ? ('Daily life in ' . $city_name) : ($city_name . ' şehir yaşamı')), 'transport'),
    );
    $stories = '';
    foreach ($cards_spec as $style_key => $spec) {
        list($pkey, $kicker, $heading, $media_topic) = $spec;
        $body = trim((string) ($prof[$pkey] ?? ''));
        if ($body === '') { continue; }
        $img_url = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $media_topic) : '';
        if ($img_url === '') { $img_url = $cover; }
        if ($img_url === '' && class_exists('HMT_IP_Motion_City')) {
            $img_url = HMT_IP_Motion_City::topic_hero_url($city, 'home', $lang);
        }
        $img_alt = (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_alt'))
            ? HMT_Registry::card_alt($city, $media_topic, $lang)
            : '';
        if ($img_alt === '') { $img_alt = $city_name . ' — ' . $kicker; }
        $img_tag = $img_url !== ''
            ? '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($img_alt) . '" loading="lazy" decoding="async">'
            : '';
        $paragraphs = '';
        foreach (preg_split('/\R\s*\R/u', $body) ?: array($body) as $para) {
            $para = trim($para);
            if ($para !== '') { $paragraphs .= '<p>' . esc_html($para) . '</p>'; }
        }
        $stories .= '<article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--' . esc_attr($style_key) . '" id="hmth-story-' . esc_attr($style_key) . '">'
            . '<figure class="hmth-story-photo">' . $img_tag . '<span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>'
            . '<div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">' . esc_html($kicker) . '</span>'
            . '<h3>' . esc_html($heading) . '</h3>' . $paragraphs . '</div></article>';
    }
    if ($stories === '' && $raw_profile !== '') {
        $fallback_keys = array('wave','mining','food','factory','city');
        $fallback_topics = array('places','history','restaurants','economy','transport');
        if (preg_match_all('~<article\b[^>]*>\s*<span class="hmtmotion__story-label">(.*?)</span>([\s\S]*?)</article>~u', $raw_profile, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $idx => $m) {
                $style_key = $fallback_keys[$idx % 5];
                $media_topic = $fallback_topics[$idx % 5];
                $kicker = trim(wp_strip_all_tags($m[1]));
                $img_url = class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $media_topic) : '';
                if ($img_url === '') { $img_url = $cover; }
                if ($img_url === '' && class_exists('HMT_IP_Motion_City')) {
                    $img_url = HMT_IP_Motion_City::topic_hero_url($city, 'home', $lang);
                }
                $img_tag = $img_url !== '' ? '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($city_name . ' — ' . $kicker) . '" loading="lazy" decoding="async">' : '';
                $stories .= '<article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--' . esc_attr($style_key) . '" id="hmth-story-' . esc_attr($style_key) . '">'
                    . '<figure class="hmth-story-photo">' . $img_tag . '<span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>'
                    . '<div class="hmth-story-copy"><span class="hmtmotion__story-label hmth-story-kicker">' . esc_html($kicker) . '</span>'
                    . $m[2] . '</div></article>';
            }
        }
    }
    if ($stories === '') { return false; }
    $section_title = $en ? ('Get to know ' . $city_name) : ('Şehri tanıyın');
    return '<section id="hmtip-profile" class="hmtip__profile hmth-home-profile" aria-labelledby="hmth-profile-title">'
        . '<div class="hmth-profile-intro"><span class="hmth-profile-decor" aria-hidden="true"></span>'
        . '<h2 id="hmth-profile-title" class="hmtip__sectiontitle hmth-profile-title">' . esc_html($section_title) . '</h2>'
        . '<p class="hmtmotion__lead">' . esc_html($lead) . '</p></div><div class="hmth-stories">' . $stories . '</div></section>';
}
