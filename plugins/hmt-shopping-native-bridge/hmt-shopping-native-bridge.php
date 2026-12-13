<?php
/**
 * Plugin Name: HMT Zonguldak Alışveriş — Native Editorial Bridge
 * Description: HMT shopping 0.2.0 ve Tasarım Merkezi tasarımına eklenen, yalnız Zonguldak TR/EN alışveriş URL'leri için özgün ilk-HTML editoryal iyileştirme. İşletme, banner, filtre ve mevcut kayıtlar korunur.
 * Version: 0.3.0
 * Requires PHP: 7.4
 * Text Domain: hmt-shopping-native-bridge
 */
if (!defined('ABSPATH')) { exit; }
if (!defined('HMT_SHOP_NATIVE_VERSION')) define('HMT_SHOP_NATIVE_VERSION', '0.3.0');

function hmt_shop_native_language() {
    if (is_admin() || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET'
        || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu'] !== 'shopping'
        || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return false;
    if (function_exists('hmt_dc_shop_renderer') && hmt_dc_shop_renderer('zonguldak') !== 'legacy') return false;
    $id=is_page(6984)?6984:(is_page(6985)?6985:0);
    if (!$id) return false;
    $base=HMT_Central_Core::staging_base_path();
    $path=wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''),PHP_URL_PATH);
    $expected=wp_parse_url((string)get_permalink($id),PHP_URL_PATH);
    $host=strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
    $page=get_post($id);
    if ($host==='' || $host!==$home_host || !$expected || rtrim((string)$path,'/')!==rtrim($expected,'/')
        || ($id===6985 && $base===null) || (int)get_queried_object_id()!==$id
        || !$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
        || pll_get_post_language($id,'slug')!==($id===6984?'tr':'en')
        || pll_get_post_language($id===6984?6985:6984,'slug')!==($id===6984?'en':'tr')
        || (int)pll_get_post($id,$id===6984?'en':'tr')!==($id===6984?6985:6984)
        || (int)pll_get_post($id===6984?6985:6984,$id===6984?'tr':'en')!==$id) return false;
    return $id===6984?'tr':'en';
}
function hmt_shop_native_target() {
    return hmt_shop_native_language()!==false;
}


/** Additional 04–13 shopping cards. Pexels originals have been imported into
 * WordPress media library; do not print photo source, caption, or photo credit.
 * Generic category imagery must not imply a specific local shop was photographed. */
function hmt_shop_native_chapter_rows($lang) {
    $chapters = array(
      array(4, 'DENİZİN BEREKETİ VE KIYI LEZZETLERİ', 'Taze balık tezgâhları ve deniz ürünleri', 'Karadeniz kıyısı boyunca uzanan Zonguldak sahil hattında, mevsimine göre palamut, hamsi, mezgit ve istavrit gibi taze deniz ürünlerine ulaşabilirsiniz. Merkez liman çevresi ile Karadeniz Ereğli ve Kilimli’deki balıkçı barınakları yakınındaki satış noktalarında günlük ürünleri araştırabilirsiniz. Balık alışverişinde ürünün tazeliğine ve av yasağı dönemlerine dikkat edin.', 9846, 'Taze balıkların sıralandığı pazar tezgâhı', 'wave'),
      array(5, 'ZONGULDAK’IN TESCİLLİ DEĞERLERİ', 'Coğrafi işaretli ürünlerle şehrin imzası', 'Zonguldak’ın kültürel ve gastronomik mirasını yansıtan coğrafi işaretli ürünler, şehirden alınabilecek nitelikli hatıralardandır. Karadeniz Ereğli Osmanlı çileği ve Devrek beyaz baklavası tescilli örneklerdir; Alaplı fındığı da bölgenin üretim kültüründe yer alır ancak burada coğrafi işaret tescilli olarak sunulmaz. Ürünü yerel üreticiden veya kooperatif satış noktasından alırken etiketi ve varsa tescil amblemini kontrol edin.', 9847, 'Türkiye’de hasat edilmiş kabuklu fındıklar', 'seal'),
      array(6, 'EMEĞİN VE MADENCİLİĞİN HATIRASI', 'Madenci temalı hediyelikler ve kömür objeler', 'Türkiye’nin ilk taşkömürü havzalarından biri olan Zonguldak’ta madencilik kültürü hediyelik eşya tezgâhlarına da yansır. Taşkömüründen işlenmiş dekoratif biblolar, minyatür madenci fenerleri, baret anahtarlıklar ve madenci heykelleri şehir merkezindeki hediyelik eşya dükkânlarında araştırılabilir. Kentin kimliğini yansıtan özgün bir anı için ürünün gerçekten yerel üretim olup olmadığını satıcıdan öğrenin.', 9848, 'Madenci baretleri ve maden lambalarının bulunduğu raflar', 'coal'),
      array(7, 'ÜRETİCİDEN DOĞRUDAN SOFRAYA', 'Kadın kooperatifleri ve yerel üretim atölyeleri', 'Zonguldak genelinde faaliyet gösteren kadın girişimi üretim ve işletme kooperatifleri, el emeği ürünleri doğrudan tüketiciyle buluşturur. Ev yapımı reçeller, erişte, sirke, örgü bebekler ve ahşap boyama ürünleri bu kooperatiflerin satış noktalarında bulunabilir. Yerel ekonomiyi ve kadın istihdamını desteklemek için ilçe merkezlerindeki güncel kooperatif stantlarını araştırabilirsiniz.', 9849, 'Atölyede el işi üretimi yapan kadınlar', 'craft'),
      array(8, 'ORMANIN SESSİZ ARMAĞANLARI', 'Kestane, ıhlamur ve doğal bitkiler', 'Zonguldak’ın zengin bitki örtüsüne sahip ormanlık alanlarından elde edilen kestane, ıhlamur ve kuşburnu gibi ürünler sonbahar ve kış aylarında tezgâhlarda yerini alır. Alaplı, Devrek ve Gökçebey çevresindeki üretici pazarlarında kurutulmuş veya taze ürünler bulunabilir. Yabani mantar gibi riskli ürünleri tanımadığınız kişilerden satın almayın; güvenilir ve denetimli satış noktalarını tercih edin.', 9850, 'Pazar tezgâhında satışa sunulan kestaneler', 'forest'),
      array(9, 'TARİHİN İZİNDE NOSTALJİK DURAKLAR', 'Antikacılar, sahaflar ve eski eşya dükkânları', 'Şehrin köklü geçmişine meraklı olanlar için merkezdeki ara sokaklar ve pasajlarda yer alan sahaflar ile antikacılar farklı bir keşif alanı sunabilir. Eski madencilik belgeleri, nostaljik kartpostallar, plaklar ve ikinci el kitaplar bu dükkânlarda incelenebilir. Nadir parçalar arıyorsanız esnafla sohbet ederek koleksiyon ürünlerinin geçmişi ve özgünlüğü hakkında bilgi alabilirsiniz.', 9851, 'Eski kitaplar ve haritalarla dolu sahaf dükkânı', 'vintage'),
      array(10, 'EV VE SOFRA KÜLTÜRÜ', 'El işçiliği bakır, ahşap ve sepet ürünleri', 'Bölgenin kırsal yaşam kültürünün bir parçası olan fındık çubuğundan örülmüş sepetler, ahşap kaşıklar ve el dövmesi mutfak gereçleri geleneksel zanaatları hatırlatır. Kırsal mahallelerden gelen ustaların ürettiği işlevsel ürünleri ilçe merkezlerindeki züccaciye ve el sanatları dükkânlarında araştırabilirsiniz. El işçiliği ile seri üretimi ayırt etmek için üretim yöntemini sorun.', 9852, 'Geleneksel pazarda bakır eşyalar ve örgü sepetler', 'weave'),
      array(11, 'TATLI MOLALAR VE HEDİYELİK PAKETLER', 'Zonguldak’a özgü unlu mamuller ve tatlılar', 'Alışveriş turuna kısa bir mola vermek veya sevdiklerinize tatlı bir ikram götürmek için yerel fırın ve pastaneleri ziyaret edebilirsiniz. Devrek’in tescilli beyaz baklavası, cevizli kömeç ve yöresel börek çeşitleri hediyelik olarak değerlendirilebilir. Şerbetli ve sütlü tatlılarda günlük üretim yapan işletmeleri tercih edin; paketleme ve taşıma koşullarını sorun.', 9853, 'Fırın vitrininde sergilenen geleneksel baklavalar', 'sweet'),
      array(12, 'KIŞ HAZIRLIKLARI VE DOĞAL KİLER', 'Kurutulmuş meyveler, pekmez ve turşu çeşitleri', 'Karadeniz ikliminin sunduğu meyve ve sebzeler geleneksel yöntemlerle kışlık kiler ürünlerine dönüştürülür. Kızılcık tarhanası, armut ve elma kurusu, pekmez ile ev yapımı turşular yöresel şarküterilerin raflarında yer alabilir. Satın alırken içerik, üretim tarihi, muhafaza koşulları ve üretici bilgilerini kontrol edin.', 9854, 'Pazar tezgâhında çeşitli turşu kavanozları', 'pantry'),
      array(13, 'AKILLI VE GÜVENLİ ALIŞVERİŞ REHBERİ', 'Çalışma saatleri, ulaşım ve ödeme ipuçları', 'Zonguldak’taki alışveriş merkezlerinde çalışma saatleri işletmeye göre değişir; birçok AVM yaklaşık 10.00–22.00 saatleri arasında hizmet verirken, ilçe çarşıları ve yerel esnaf daha erken kapanabilir. Küçük atölyelerde ve semt pazarlarında kartlı ödeme imkânı sınırlı olabileceğinden yanınızda bir miktar nakit bulundurmak faydalıdır. İlçeler arası alışveriş rotası için toplu taşıma ve dolmuş saatlerini yola çıkmadan kontrol edin.', 9855, 'Mağazada ödeme terminali ile kartlı ödeme yapan müşteri', 'tip'),
    );
    if ($lang === 'en') {
      $chapters = array(
        array(4, 'SEA BOUNTY AND COASTAL FLAVOURS', 'Fresh fish stalls and seafood', 'Along Zonguldak’s Black Sea coastline, seasonal seafood may include horse mackerel, anchovy, whiting and Atlantic mackerel. Explore sales points around the central harbour and near the fishing shelters in Karadeniz Ereğli and Kilimli. Check freshness and fishing-ban periods when buying fish.', 9846, 'Fresh fish arranged on a market stall', 'wave'),
        array(5, 'ZONGULDAK’S REGISTERED SPECIALITIES', 'Products carrying a geographical indication', 'Geographical-indication products reflect part of Zonguldak’s cultural and culinary heritage and can make distinctive gifts. Karadeniz Ereğli Ottoman strawberry and Devrek white baklava are registered examples. Alaplı hazelnut belongs to the region’s production culture but is not presented here as a geographical-indication product. Check labels and registration marks when buying from a producer or cooperative.', 9847, 'Shelled hazelnuts harvested in Türkiye', 'seal'),
        array(6, 'TRACES OF LABOUR AND MINING', 'Mining-themed gifts and coal objects', 'In Zonguldak, one of Türkiye’s first hard-coal basins, mining culture is reflected on gift stalls. Decorative objects made from coal, miniature miners’ lamps, hard-hat keyrings and miner figurines can be found in shops in the city centre. Ask the seller whether a product is genuinely made locally if you want a distinctive reminder of the city.', 9848, 'Miner helmets and mining lamps on shelves', 'coal'),
        array(7, 'FROM THE PRODUCER TO THE TABLE', 'Women’s cooperatives and local production workshops', 'Women-led production and business cooperatives across Zonguldak bring handmade products directly to consumers. Homemade preserves, erişte noodles, vinegar, knitted toys and painted wooden items may be sold at their outlets. Look for current cooperative stalls in district centres to support the local economy and women’s employment.', 9849, 'Women making handicrafts in a workshop', 'craft'),
        array(8, 'THE FOREST’S QUIET GIFTS', 'Chestnuts, linden and natural plants', 'Products from Zonguldak’s forested landscapes, such as chestnuts, linden and rosehips, appear on stalls in autumn and winter. Dried or fresh products may be available at producer markets around Alaplı, Devrek and Gökçebey. Do not buy wild mushrooms from people you do not know if you cannot identify them safely; prefer reliable, inspected sellers.', 9850, 'Chestnuts offered for sale on a market stall', 'forest'),
        array(9, 'NOSTALGIC STOPS THROUGH HISTORY', 'Antique shops, second-hand bookshops and vintage stores', 'Side streets and shopping passages in the city centre offer a different kind of discovery for visitors interested in the city’s past. Old mining documents, nostalgic postcards, records and second-hand books can be explored in these shops. If you are looking for a rare item, ask the owner about its history and authenticity.', 9851, 'A second-hand bookshop filled with old books and maps', 'vintage'),
        array(10, 'HOME AND TABLE CULTURE', 'Handwoven copper, wood and basketware', 'Baskets woven from hazelnut sticks, wooden spoons and hand-hammered kitchenware recall the region’s rural craft traditions. Look for functional pieces made by local craftspeople in houseware and handicraft shops in district centres. Ask about the production method to distinguish handmade work from mass-produced items.', 9852, 'Copperware and woven baskets in a traditional market', 'weave'),
        array(11, 'SWEET BREAKS AND GIFT BOXES', 'Zonguldak pastries and sweets', 'Visit local bakeries and patisseries for a break during your shopping route or a sweet gift for loved ones. Registered Devrek white baklava, walnut-filled kömeç and regional pastry varieties are worth considering. Prefer businesses that make syrup-based and milk-based sweets fresh daily, and ask about packaging and transport.', 9853, 'Traditional baklava displayed in a bakery window', 'sweet'),
        array(12, 'WINTER PREPARATIONS AND NATURAL STORES', 'Dried fruit, molasses and pickles', 'Fruit and vegetables from the Black Sea climate are traditionally turned into winter stores. Sour-cherry tarhana, dried pears and apples, molasses and homemade pickles may be found in regional delicatessens. Check ingredients, production date, storage conditions and producer information when buying.', 9854, 'Various jars of pickles on a market stall', 'pantry'),
        array(13, 'SMART AND SAFE SHOPPING GUIDE', 'Opening hours, transport and payment tips', 'Opening hours at Zonguldak’s shopping centres vary by business. While many malls operate roughly from 10:00 to 22:00, district bazaars and small shops may close earlier. Card payment can be limited in small workshops and neighbourhood markets, so carrying some cash is useful. Check public-transport and minibus times before setting out on a shopping route between districts.', 9855, 'A customer paying by card at a shop terminal', 'tip'),
      );
    }
    return $chapters;
}

/** Panel (Tasarım Merkezi) slot tanımları: kalıcı bölüm kimlikleri ve TR/EN ortak varsayılan medya. */
function hmt_shop_native_chapter_slot_defs() {
    $defs = array();
    foreach (hmt_shop_native_chapter_rows('tr') as $row) {
        list($num, $eyebrow, $title, $description, $photo_id, $alt, $motif) = $row;
        $defs[] = array(
            'id' => sprintf('hmtshop-chapter-%02d', $num),
            'title' => $title,
            'kicker' => sprintf('%02d · %s', $num, $eyebrow),
            'media_id' => (int) $photo_id,
        );
    }
    return $defs;
}

/** Merkezî seçim: hmtshop'in 3 bölümüyle aynı TR/EN ortak depo sözleşmesi. */
function hmt_shop_native_selected_chapter_media($id) {
    if (!function_exists('hmt_dc_cm_section_store_value')) { return 0; }
    return (int) hmt_dc_cm_section_store_value('shopping_chapters', 'zonguldak', 'shopping', $id);
}

function hmt_shop_native_additional_chapters() {
    $html = '';
    foreach (hmt_shop_native_chapter_rows(hmt_shop_native_language() === 'en' ? 'en' : 'tr') as $row) {
        list($num, $eyebrow, $title, $description, $photo_id, $alt, $motif) = $row;
        $id = sprintf('hmtshop-chapter-%02d', $num);
        $selected = hmt_shop_native_selected_chapter_media($id);
        if ($selected > 0 && $selected !== $photo_id && wp_attachment_is_image($selected)
            && (!class_exists('HMT_IP_Motion_City') || !method_exists('HMT_IP_Motion_City', 'public_image_attachment') || HMT_IP_Motion_City::public_image_attachment($selected))) {
            $photo_id = $selected;
        }
        if (!wp_attachment_is_image($photo_id)) return ''; // Fail closed: require all ten verified media assets.
        $img = wp_get_attachment_image($photo_id, 'large', false, array(
            'alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async',
        ));
        if (!$img) return '';
        $html .= '<article id="' . esc_attr($id) . '" class="hmtshop-chapter hmtshop-extra-chapter hmtshop-motif-' . esc_attr($motif) . '">'
               . '<div class="hmtshop-copy"><span class="hmtshop-kicker">' . esc_html(sprintf('%02d', $num) . ' · ' . $eyebrow) . '</span>'
               . '<h3>' . esc_html($title) . '</h3><p>' . esc_html($description) . '</p></div>'
               . '<figure>' . $img . '</figure></article>';
    }
    return $html;
}

/**
 * Extract one complete nested DIV, without touching its child cards.
 * A non-greedy regex would truncate at the first inner </div> and lose data.
 */
function hmt_shop_native_complete_div($html, $start) {
    if (!is_string($html) || !is_int($start) || $start < 0) return '';
    $tail = substr($html, $start);
    if (!preg_match_all('~</?div\b[^>]*>~i', $tail, $tokens, PREG_OFFSET_CAPTURE)) return '';
    $depth = 0;
    foreach ($tokens[0] as $token) {
        $tag = $token[0];
        if (stripos($tag, '</div') === 0) {
            $depth--;
            if ($depth === 0) return substr($tail, 0, $token[1] + strlen($tag));
            if ($depth < 0) return '';
        } else {
            $depth++;
        }
    }
    return '';
}

function hmt_shop_native_banner_tags($html) {
    $pattern = '~<div\b(?=[^>]*\bclass=["\'][^"\']*\bhmtcb-topic-placement\b[^"\']*["\'])(?=[^>]*\bdata-hmtcb-topic=["\']shopping["\'])[^>]*>~i';
    preg_match_all($pattern, $html, $matches);
    return $matches[0];
}
function hmt_shop_native_banner_count($html, $placement) {
    $count = 0;
    foreach (hmt_shop_native_banner_tags($html) as $tag) {
        if (preg_match('~\bdata-hmtcb-placement=["\']'.preg_quote($placement, '~').'["\']~i', $tag)) $count++;
    }
    return $count;
}

/** Move the existing *bottom* shopping showcase before the Zonguldak
 * page footer, AFTER the district block and 15 guide navigation. Never clone it. */
function hmt_shop_native_relocate_bottom_banner($html) {
    $match_pattern = '~<div\b(?=[^>]*\bclass="[^"]*\bhmtcb-topic-placement\b)(?=[^>]*\bdata-hmtcb-topic="shopping")(?=[^>]*\bdata-hmtcb-placement="bottom")[^>]*>~i';
    if (preg_match_all($match_pattern, $html, $all, PREG_OFFSET_CAPTURE) !== 1) return $html;
    $start = $all[0][0][1];
    $fragment = hmt_shop_native_complete_div($html, $start);
    if ($fragment === '' || strpos($fragment, 'hmtcb-zone--bottom') === false || strpos($fragment, 'hmtcb-card') === false) return $html;
    $footer_pattern = '~<footer\b[^>]*class="[^"]*\bhmtmotion__footer\b[^"]*"[^>]*>~i';
    if (preg_match_all($footer_pattern, $html, $footers, PREG_OFFSET_CAPTURE) !== 1) return $html;
    $footer_start = $footers[0][0][1];
    $guide_start = strpos($html, 'id="hmtmotion-more-guides-title"');
    if ($footer_start <= $start || $guide_start === false || $guide_start <= $start || $guide_start >= $footer_start) return $html;
    $without = substr_replace($html, '', $start, strlen($fragment));
    $insert_at = strpos($without, $footers[0][0][0]);
    if ($insert_at === false) return $html;
    return substr_replace($without, "\n" . $fragment . "\n", $insert_at, 0);
}

/** Conservative first-HTML transform. Never manipulate another topic. */
function hmt_shop_native_rewrite($content) {
    if (!hmt_shop_native_target() || !is_string($content)) return $content;
    if (strpos($content, '<!-- hmt-shopping-native-v1 -->') !== false) return $content;
    $lang=hmt_shop_native_language();
    $en=$lang==='en';
    if (strpos($content, 'hmtip__hero') === false
        || (!$en && strpos($content, 'Alışveriş Rehberi') === false && strpos($content, 'Alışveriş İşletmeleri') === false)
        || ($en && strpos($content, 'Zonguldak Shopping Businesses') === false && strpos($content, 'Zonguldak Shopping Guide') === false)) {
        return $content;
    }

    // Fail closed if the original hero structure changes: never remove cards or banners.
    $pattern = '~<header\b[^>]*class="[^"]*\bhmtip__hero\b[^"]*\bhmtmotion__cover\b[^"]*"[^>]*>.*?</header>~s';
    if (preg_match_all($pattern, $content, $headers) !== 1) return $content;
    $photo_id = 9821; // User-supplied shopping photograph
    $alt = $en ? 'Colourful textiles and handmade bags in a traditional shop window' : 'Renkli dokumalar ve el işi çantalarla geleneksel alışveriş vitrini';
    $image_attributes = array(
        'class' => 'hmt-shop-native-photo', 'loading' => 'eager',
        'fetchpriority' => 'high', 'decoding' => 'async',
    );
    $selected_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', 'shopping', $en ? 'en' : 'tr');
    $image = '';
    if ($selected_id > 0 && $selected_id !== $photo_id && class_exists('HMT_IP_Motion_City')
        && HMT_IP_Motion_City::public_image_attachment($selected_id)) {
        $selected_alt = trim((string) get_post_meta($selected_id, '_wp_attachment_image_alt', true));
        $image = wp_get_attachment_image($selected_id, 'full', false, $image_attributes + array(
            'alt' => $selected_alt !== '' ? $selected_alt : ($en ? 'Zonguldak Shopping Guide cover' : 'Zonguldak Alışveriş Rehberi kapağı'),
        ));
    }
    if (!$image && wp_attachment_is_image($photo_id)) {
        $image = wp_get_attachment_image($photo_id, 'full', false, $image_attributes + array('alt' => $alt));
    }
    if (!$image) return $content;
    $heroTitle=$en?'Zonguldak Shopping Guide':'Zonguldak Alışveriş Rehberi';
    $heroSummary=$en?'The colours of the bazaars, the work of local craftspeople and the regional products of the Black Sea':'Çarşıların renkleri, ustaların emeği, Karadeniz’in yöresel ürünleri';
    $contactUrl=$en?get_permalink(1535):get_permalink(1202);
    $hero = '<header class="hmtip__hero hmtmotion__cover hmt-shop-native-hero" aria-label="'.esc_attr($heroTitle).'">'
       . $image . '<div class="hmtmotion__covertext hmt-shop-native-covertext">'
       . '<span class="hmt-shop-native-kicker">HELLO MY TÜRKİYE · ZONGULDAK</span>'
       . '<h1>'.esc_html($heroTitle).'</h1>'
       . '<p>'.esc_html($heroSummary).'</p>'
       . '<nav class="hmt-shop-native-actions" aria-label="'.esc_attr($en?'Zonguldak shopping guide quick links':'Alışveriş rehberi hızlı bağlantıları').'">'
       . '<a href="#hmtfood-list">'.esc_html($en?'Discover businesses':'İşletmeleri keşfet').'</a>'
       . '<a href="' . esc_url($contactUrl) . '">'.esc_html($en?'Introduce your business':'İşletmeni tanıt').'</a>'
       . '</nav></div></header>';
    $next = preg_replace($pattern, $hero, $content, 1);
    if (!is_string($next) || $next === $content) return $content;

    // If the existing business directory has no anchor, add one at its *real* heading.
    $businessTitle=$en?'Zonguldak Shopping Businesses':'Zonguldak’ın Alışveriş İşletmeleri';
    if (strpos($next, 'id="hmtfood-list"') === false && strpos($next, "id='hmtfood-list'") === false) {
        $next = preg_replace('~(<h[23][^>]*>\s*'.preg_quote($businessTitle,'~').'\s*</h[23]>)~',
            '<span id="hmtfood-list" tabindex="-1"></span>$1', $next, 1);
    }
    // Remove only the *duplicate guide heading*; retain its section, listings,
    // banners and actual description paragraphs. The new semantic hero is H1.
    if (strpos($next, 'id="hmtip-topic-guide"') !== false) {
        $next = preg_replace('~<h2\b[^>]*>\s*'.preg_quote($heroTitle,'~').'\s*</h2>~u', '', $next, 1);
    }
    // The Astra theme may print the province's generic page title before the
    // Core topic output. Only remove that exact heading when it occurs exactly
    // once; the new topic hero supplies the sole meaningful H1.
    $generic_title_pattern = '~<h1\b[^>]*>\s*Zonguldak\s*</h1>~u';
    if (preg_match_all($generic_title_pattern, $next) === 1) {
        $next = preg_replace($generic_title_pattern, '', $next, 1);
    }

    // One original directory-intro banner duplicates the new, server-rendered
    // hero. Remove only that exact banner, never its following district/service
    // filters, business grid or banners. Bail out if original markup changes.
    $directory_intro_pattern = '~<div\b[^>]*class="[^"]*\bhmtfood__intro\b[^"]*"[^>]*>.*?</div>\s*(?=<nav\b[^>]*class="[^"]*\bhmtfood__filter\b)~su';
    $directoryIntroLabel=$en?'ZONGULDAK LOCAL GUIDE':'ZONGULDAK YEREL REHBER';
    if (preg_match_all($directory_intro_pattern, $next, $directory_intros) === 1
        && strpos($directory_intros[0][0], $directoryIntroLabel) !== false
        && strpos($directory_intros[0][0], 'hmtfood__intro-actions') !== false) {
        $updated = preg_replace($directory_intro_pattern, '', $next, 1);
        if (is_string($updated)) $next = $updated;
    }

    // The original shopping 0.2.0 also prints a second stock-photo hero in its
    // guide opening. Keep its useful visitor text and three topic shortcuts;
    // remove only the duplicated header with the unrelated stock photo.
    $duplicate_guide_hero_pattern = '~(<section\b[^>]*class="[^"]*\bhmtshop-opening\b[^"]*"[^>]*>\s*)<header\b[^>]*class="[^"]*\bhmtshop-hero\b[^"]*"[^>]*>.*?</header>\s*~su';
    if (preg_match_all($duplicate_guide_hero_pattern, $next, $duplicate_headers) === 1
        && strpos($duplicate_headers[0][0], 'HELLO MY TÜRKİYE · ZONGULDAK') !== false
        && strpos($duplicate_headers[0][0], 'pexels-photo-15068211') !== false) {
        $updated = preg_replace($duplicate_guide_hero_pattern, '$1', $next, 1);
        if (is_string($updated)) $next = $updated;
    }

    // v0.1.24 — original source markup, confirmed on the visitor response:
    // <section class="hmtfood__directory-intro"><span>YEREL REHBER</span></p></section>
    // The previous rule accidentally matched an unrelated div; this exact empty
    // section is the decorative ribbon the visitor still sees. Remove the whole
    // empty section, not the following directory content or chapter section.
    $localLabel=$en?'LOCAL\s+INFORMATION':'YEREL\s+REHBER';
    $orphan_real = '~<section\b[^>]*class="[^"]*\bhmtfood__directory-intro\b[^"]*"[^>]*>\s*<span>\s*'.$localLabel.'\s*</span>\s*(?:</p>\s*)?</section>~u';
    if (preg_match_all($orphan_real, $next) === 1) {
        $without = preg_replace($orphan_real, '', $next, 1);
        if (is_string($without)) $next = $without;
    }

    // Remove the single orphaned "YEREL REHBER" label directly above the
    // 01–13 shopping cards. This exact heading has no descriptive content;
    // leave the parent wrapper and the editorial grid completely intact.
    $orphan_label_pattern = '~<div\b[^>]*class="[^"]*\bhmtfood__section-head\b[^"]*"[^>]*>\s*<strong>\s*'.$localLabel.'\s*</strong>\s*</div>\s*(?=<section\b[^>]*id="hmt-shopping-editorial"[^>]*class="[^"]*\bhmtshop-editorial\b)~u';
    if (preg_match_all($orphan_label_pattern, $next) === 1) {
        $without_label = preg_replace($orphan_label_pattern, '', $next, 1);
        if (is_string($without_label)) $next = $without_label;
    }

    // Extend the ORIGINAL editorial section, not a parallel block. 01–03 and
    // all original listings, filters, banners and footer remain untouched.
    if (strpos($next, 'id="hmtshop-avm"') !== false
        && strpos($next, 'id="hmtshop-zanaat"') !== false
        && strpos($next, 'id="hmtshop-pazar"') !== false
        && strpos($next, 'id="hmtshop-chapter-04"') === false) {
        $chapters = hmt_shop_native_additional_chapters();
        if ($chapters !== '') {
            $editorial_end = '~(</article>\s*)(</section>\s*<h2\b[^>]*>\s*'.preg_quote($businessTitle,'~').'\s*</h2>)~u';
            if (preg_match_all($editorial_end, $next) === 1) {
                $changed = preg_replace_callback($editorial_end, static function($m) use ($chapters) {
                    return $m[1] . $chapters . $m[2];
                }, $next, 1);
                if (is_string($changed)) $next = $changed;
            }
        }
    }

    // Relocate the original bottom business showcase only after all shopping
    // chapters, listings, district buttons and 15-guide navigation.
    $next = hmt_shop_native_relocate_bottom_banner($next);
    // WordPress can include JavaScript templates in the signed-in toolbar.
    // Validate rendered shopping content without counting client-side template tokens.
    $visibleNext = $en ? preg_replace('~<!--.*?-->|<(script|style|template)\b[^>]*>.*?</\1\s*>~is', '', $next) : '';
    if ($en && (!is_string($visibleNext) || substr_count($next,'class="hmtshop-chapter ')!==13
        || substr_count($next,'id="hmtshop-chapter-')!==10
        || substr_count($next,'class="hmtfood__card ')!==3
        || count(hmt_shop_native_banner_tags($next))!==2
        || hmt_shop_native_banner_count($next,'top')!==1
        || hmt_shop_native_banner_count($next,'bottom')!==1
        || strpos($next,'id="hmt-zng-ZNG-068"')===false || strpos($next,'id="hmt-zng-ZNG-069"')===false || strpos($next,'id="hmt-zng-ZNG-070"')===false
        || strpos($next,'listing_id=9220')===false || strpos($next,'listing_id=9221')===false || strpos($next,'listing_id=9222')===false
        || preg_match('~{{[\s\S]*?}}~',$visibleNext))) {
        if (isset($_GET['hmtshop_probe']) && is_string($_GET['hmtshop_probe'])
            && wp_unslash($_GET['hmtshop_probe']) === 'qa-20261124') {
            return $content . '<h6>HMT-QA en_validation_gate=FAIL</h6>';
        }
        return $content;
    }

    // Opt-in server-only acceptance probe. Never adds anything to the normal page.
    if (isset($_GET['hmtshop_probe']) && is_string($_GET['hmtshop_probe'])
        && wp_unslash($_GET['hmtshop_probe']) === 'qa-20261124') {
        $qa = array(
          'lang' => $lang,
          'extra_chapters' => substr_count($next, 'id="hmtshop-chapter-'),
          'intro_removed' => strpos($next, 'ZONGULDAK YEREL REHBER') === false,
          'filters_kept' => strpos($next, 'hmtfood__filter') !== false,
          'duplicated_photo_removed' => strpos($next, 'pexels-photo-15068211') === false,
          'guide_nav_kept' => strpos($next, 'hmtshop-zanaat') !== false,
          'business_list_kept' => strpos($next, 'hmtfood__result-count') !== false,
          'chapters_kept' => strpos($next, 'id="hmtshop-avm"') !== false && strpos($next, 'id="hmtshop-pazar"') !== false,
          'original_3_cards_kept' => strpos($next, 'Devrek Bastonevi') !== false && strpos($next, 'Aynur Abla') !== false && strpos($next, 'Hafize Ana') !== false,
          'extra_04_to_13' => strpos($next, 'id="hmtshop-chapter-04"') !== false && strpos($next, 'id="hmtshop-chapter-13"') !== false,
          'orphan_guide_label_removed' => strpos($next, 'YEREL REHBER') === false,
          'bottom_showcase_moved' => substr_count($next, 'data-hmtcb-placement="bottom"') === 1
             && strpos($next, 'data-hmtcb-placement="bottom"') > strpos($next, 'id="hmtmotion-more-guides-title"')
             && strpos($next, 'data-hmtcb-placement="bottom"') < strpos($next, '<footer class="hmtmotion__footer"'),
        );
        foreach ($qa as $name => $ok) $next .= '<h6>HMT-QA ' . esc_html($name) . '=' . ($ok ? 'yes' : 'NO') . '</h6>';
    }
    return hmt_shop_native_g17_parity($next, $en);
}

function hmt_shop_native_g17_parity($html, $en) {
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }

    $assets = WP_PLUGIN_DIR . '/hmt-central-registry/data/zonguldak-en-images.json';
    $data = is_readable($assets) ? json_decode(file_get_contents($assets), true) : [];
    $photos = [];
    foreach ($data['shopping']['images'] ?? [] as $rule) {
        $id = basename($rule['from'] ?? '');
        if (in_array($id, ['zng-068.webp', 'zng-069.webp', 'zng-070.webp'], true)
            && ($rule['role'] ?? '') === 'card' && !empty($rule['to'])
        ) {
            $photos[$id] = content_url($rule['to']);
        }
    }

    $tags = new WP_HTML_Tag_Processor($html);
    $claim = $en && get_post_status(9904) === 'publish' ? get_permalink(9904) : '';
    while ($tags->next_tag()) {
        if ($tags->get_tag() === 'A' && $claim && $tags->has_class('hmtcb-claim')) {
            $old = $tags->get_attribute('href');
            if (is_string($old) && wp_parse_url($old, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST)) {
                parse_str((string) wp_parse_url($old, PHP_URL_QUERY), $args);
                if (isset($args['listing_id']) && is_string($args['listing_id']) && ctype_digit($args['listing_id'])) {
                    $tags->set_attribute('href', add_query_arg('listing_id', $args['listing_id'], $claim));
                }
            }
        }
        if ($tags->get_tag() === 'IMG') {
            $src = $tags->get_attribute('src');
            if (is_string($src) && str_starts_with($src, content_url('plugins/hmt-central-core/'))) {
                $image = $photos[basename((string) wp_parse_url($src, PHP_URL_PATH))] ?? '';
                if ($image !== '') {
                    $tags->set_attribute('src', $image);
                    $tags->remove_attribute('srcset');
                    $tags->remove_attribute('sizes');
                }
            }
        }
    }

    $html = $tags->get_updated_html();
    if ($en) {
        $labels = ['alışveriş' => 'Shopping', 'restoranlar' => 'Restaurants', 'ekonomi & osb' => 'Economy & Industrial Zones'];
        $html = preg_replace_callback('~(<p\b[^>]*class="hmtcb-type"[^>]*>)([^<]*)(</p>)~i', static function ($match) use ($labels) {
            $label = mb_strtolower(trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'UTF-8');
            return isset($labels[$label]) ? $match[1] . esc_html($labels[$label]) . $match[3] : $match[0];
        }, $html) ?? $html;
    }
    return $html;
}
add_action('template_redirect', function () {
    if (hmt_shop_native_target()) ob_start('hmt_shop_native_rewrite');
}, -1000000);

add_filter('body_class', function($classes) {
    if (hmt_shop_native_target()) $classes[] = 'hmt-shop-native';
    return $classes;
}, 100);

add_action('wp_enqueue_scripts', function () {
    if (!hmt_shop_native_target()) return;
    wp_enqueue_style('hmt-shop-native-editorial', plugins_url('assets/shop-native.css', __FILE__),
      array(), HMT_SHOP_NATIVE_VERSION);
}, 1200);

/** Preserve staging's robots/noindex policy. Only correct shopping-specific presentation tags. */
function hmt_shop_native_seo($kind, $original) {
    if (!hmt_shop_native_target()) return $original;
    if ($kind === 'title') return hmtshop_title();
    if ($kind === 'description') return hmtshop_desc();
    if ($kind === 'image') {
        $image = wp_get_attachment_image_url(9821, 'full');
        return $image ? $image : $original;
    }
    return $original;
}
add_filter('rank_math/frontend/title', function($v){return hmt_shop_native_seo('title', $v);}, 10000);
add_filter('rank_math/frontend/description', function($v){return hmt_shop_native_seo('description', $v);}, 10000);
add_filter('rank_math/opengraph/facebook/og_title', function($v){return hmt_shop_native_seo('title', $v);}, 10000);
add_filter('rank_math/opengraph/facebook/og_description', function($v){return hmt_shop_native_seo('description', $v);}, 10000);
add_filter('rank_math/opengraph/facebook/og_image', function($v){return hmt_shop_native_seo('image', $v);}, 10000);
add_filter('rank_math/opengraph/twitter/title', function($v){return hmt_shop_native_seo('title', $v);}, 10000);
add_filter('rank_math/opengraph/twitter/description', function($v){return hmt_shop_native_seo('description', $v);}, 10000);
add_filter('rank_math/opengraph/twitter/image', function($v){return hmt_shop_native_seo('image', $v);}, 10000);

/** Metadata from WordPress is canonical. Structured content without invented reviews/ratings. */
add_action('wp_head', function () {
    if (!hmt_shop_native_target()) return;
    $en=hmt_shop_native_language()==='en';
    $data = array('@context'=>'https://schema.org','@type'=>'CollectionPage',
      'url'=>hmtshop_url(),'name'=>$en?'Zonguldak Shopping Guide':'Zonguldak Alışveriş Rehberi',
      'description'=>hmtshop_desc(),
      'inLanguage'=>$en?'en-US':'tr-TR');
    echo '<script type="application/ld+json" id="hmt-shop-native-jsonld">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}, 21);
