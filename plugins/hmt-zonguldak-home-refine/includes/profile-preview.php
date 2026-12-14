<?php
if (!defined('ABSPATH')) exit;

/**
 * Gerçek ana sayfa tanıtım fotoğrafı alanları. Panel (Design Center home_gallery
 * sağlayıcısı) ve gerçek renderer aynı kimlik ve kaynak üzerinde çalışır: her
 * slot kalıcı bir içerik kimliği taşır (hmth-story-*), seçim TR/EN ortaktır,
 * alt metin dile özgüdür. Öncelik: panel seçimi → şehrin mevcut temel fotoğrafı
 * → güvenli varsayılan. Eski galeri seçimlerine dokunulmaz.
 */
function hmth_story_photo_ids() {
    return array('wave', 'mining', 'food', 'factory', 'city');
}

function hmth_story_photo_labels($lang = 'tr') {
    $en = $lang === 'en';
    return $en ? array(
        'wave' => 'Geography and nature', 'mining' => 'History', 'food' => 'Gastronomy',
        'factory' => 'Economy and industry', 'city' => 'Life in the city',
    ) : array(
        'wave' => 'Coğrafya ve doğa', 'mining' => 'Tarih', 'food' => 'Gastronomi',
        'factory' => 'Ekonomi ve üretim', 'city' => 'Şehirde yaşam',
    );
}

function hmth_story_photo_topics() {
    return array('wave' => 'places', 'mining' => 'history', 'food' => 'restaurants', 'factory' => 'economy', 'city' => 'transport');
}

/** Onaylı Zonguldak profil fotoğrafları (hmth_profile_html kaynaklarıyla birebir). */
function hmth_story_static_photos() {
    $base = esc_url(trailingslashit(wp_get_upload_dir()['baseurl']));
    return array(
        'wave' => array('src' => $base.'2026/11/hmt-zonguldak-yesil-kiyi-pexels-33144855-scaled.jpg', 'alt' => 'Zonguldak Karadeniz kıyısı, ormanlık tepeler ve deniz'),
        'mining' => array('src' => $base.'2026/11/hmt-zonguldak-kara-elmas-komur-pexels-10117133.jpg', 'alt' => 'Taşkömürünün doğal yapısını gösteren madencilik temalı fotoğraf, temsili'),
        'food' => array('src' => $base.'2026/11/hmt-zonguldak-yerel-mutfak-balik-pazari-pexels.jpg', 'alt' => 'Türkiye balık pazarında taze balık tezgâhı, yöresel mutfak için temsilî görsel'),
        'factory' => array('src' => $base.'2026/11/hmt-zonguldak-liman-pexels-37291535.jpg', 'alt' => 'Zonguldak limanı, Karadeniz kıyısı ve yamaçlara yayılan kent yapıları'),
        'city' => array('src' => $base.'2026/11/hmt-zonguldak-ulasim-gercek-20081438.jpg', 'alt' => 'Zonguldak şehir merkezindeki sokaklar ve günlük kent yaşamı'),
    );
}

/** Optional extra editorial sections, using existing permanent profile keys. */
function hmth_shared_story_specs($prov, $lang, $minimum = 0) {
    $en = $lang === 'en';
    $city_name = $prov[$lang] ?? '';
    $hp = (array) ($prov['homepage'] ?? array());
    $story_headings = (array) ($hp['story_headings'][$lang] ?? array());
    $cards_spec = array(
        'wave' => array('geography', $en ? 'Geography and nature' : 'Coğrafya ve doğa', $story_headings['geography'] ?? ($en ? ($city_name . ' landscape and nature') : ($city_name . ' doğası')), 'places'),
        'mining' => array('history', $en ? 'History' : 'Tarih', $story_headings['history'] ?? ($en ? ($city_name . ' historical heritage') : ($city_name . ' tarihî mirası')), 'history'),
        'food' => array('gastronomy', $en ? 'Gastronomy' : 'Gastronomi', $story_headings['gastronomy'] ?? ($en ? ($city_name . ' local cuisine') : ($city_name . ' yöresel mutfağı')), 'restaurants'),
        'factory' => array('economy', $en ? 'Economy and industry' : 'Ekonomi ve üretim', $story_headings['economy'] ?? ($en ? ($city_name . ' economy and crafts') : ($city_name . ' ekonomisi ve üretimi')), 'economy'),
        'city' => array('life', $en ? 'Life in the city' : 'Şehirde yaşam', $story_headings['life'] ?? ($en ? ('Daily life in ' . $city_name) : ($city_name . ' şehir yaşamı')), 'transport'),
    );
    $extra = array(
        'culture' => array('culture', $en ? 'Culture and traditions' : 'Kültür ve gelenekler', $story_headings['culture'] ?? ($en ? 'Living cultural heritage' : 'Yaşayan kültürel miras'), ''),
        'climate' => array('climate', $en ? 'Climate and seasons' : 'İklim ve mevsimler', $story_headings['climate'] ?? ($en ? 'Nature through the seasons' : 'Dört mevsim doğa'), ''),
        'architecture' => array('architecture', $en ? 'Architecture and settlements' : 'Mimari ve yerleşimler', $story_headings['architecture'] ?? ($en ? 'The built heritage' : 'Kent dokusu ve mimari miras'), ''),
    );
    $all = $cards_spec + $extra;
    $local = $hp['local_fields'] ?? [];
    $order = (array) ($hp['story_sections'] ?? []);
    foreach ($all as $key=>$spec) {
        if (!empty($prov['profile'][$lang][$spec[0]])) $order[] = $key;
    }
    // Allocate fixed identities before reading fields. Saving only slot 7 or
    // adding slot 8 must not move either into an earlier empty position.
    $order = array_values(array_unique($order));
    for ($i=1; count($order)<$minimum; $i++) {
        if (!in_array('extra-'.$i,$order,true)) $order[]='extra-'.$i;
    }
    foreach (array_keys($local) as $field) {
        if (preg_match('/^story_(extra-[0-9]+)_(?:title|body|image|official|order|kicker)$/D',$field,$m)) $order[]=$m[1];
    }
    $ordered = $positions = [];
    foreach (array_unique($order) as $key) {
        if (!is_string($key) || $key==='' || sanitize_key($key)!==$key) continue;
        $spec = $all[$key] ?? [$key, $en?'City guide':'Şehir rehberi', $story_headings[$key] ?? '', ''];
        $spec[2] = $local['story_'.$key.'_title'] ?? $spec[2];
        $positions[$key] = (int)($local['story_'.$key.'_order'] ?? (count($ordered)+1));
        $ordered[$key] = $spec;
    }
    uksort($ordered, static fn($x,$y)=>$positions[$x]<=>$positions[$y]);
    return $ordered;
}

/**
 * The panel and the visitor share the same list and the same seven fixed
 * identities. Missing content is padded, never hidden.
 */
function hmth_story_specs_padded($prov, $lang, $minimum = 7) {
    return hmth_shared_story_specs($prov, $lang, $minimum);
}

/** Explicit media catalogue: a missing photo is not a licence to repeat the cover. */
function hmth_shared_story_media_url($prov, $key) {
    $id = absint($prov['homepage']['story_media'][$key]['attachment_id'] ?? 0);
    if ($id < 1 || !wp_attachment_is_image($id)) { return ''; }
    if (function_exists('hmt_dc_media_is_usable') && !hmt_dc_media_is_usable($id)) { return ''; }
    $url = wp_get_attachment_image_url($id, 'large');
    return is_string($url) ? $url : '';
}

/** Optional official/local film. Plain HTTPS media URL, no HTML or script from data. */
function hmth_shared_profile_video($hp, $lang) {
    $v = $hp['video'] ?? null;
    if (!is_array($v)) { return ''; }
    $url = is_string($v['url'] ?? null) ? $v['url'] : '';
    $p = wp_parse_url($url);
    if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['pass']) || !empty($p['fragment'])) { return ''; }
    $ext = strtolower(pathinfo((string) ($p['path'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, array('webm','mp4'), true)) { return ''; }
    $title = trim((string) ($v['title'][$lang] ?? ''));
    $description = trim((string) ($v['description'][$lang] ?? ''));
    $source = trim((string) ($v['source_label'][$lang] ?? ''));
    $link = $v['source_url'] ?? $url;
    if (!is_string($link) || wp_parse_url($link,PHP_URL_SCHEME)!=='https') return '';
    if ($title === '' || $source === '' || esc_url($url) === '') { return ''; }
    return '<article class="hmtip__profilecard hmtmotion__story" id="hmth-profile-film" style="display:block;min-width:0;max-width:100%;margin-top:1.5rem">'
        . '<div class="hmth-story-copy" style="width:100%;min-width:0"><h3>' . esc_html($title) . '</h3>'
        . ($description !== '' ? '<p>' . esc_html($description) . '</p>' : '')
        . '<video controls playsinline preload="none" aria-label="' . esc_attr($title) . '" style="display:block;width:100%;max-width:100%;aspect-ratio:16/9;background:#211719"><source src="' . esc_url($url) . '" type="video/' . $ext . '"></video>'
        . '<p><a href="' . esc_url($link) . '" target="_blank" rel="noopener noreferrer">' . esc_html($source) . '</a></p></div></article>';
}

/** Renderer'ın override'sız kullandığı gerçek varsayılan fotoğraf. */
function hmth_story_default_photo_url($city, $key) {
    $topics = hmth_story_photo_topics();
    $topic = $topics[$key] ?? '';
    if ((string) $city === 'zonguldak') {
        $static = hmth_story_static_photos();
        return (string) ($static[$key]['src'] ?? '');
    }
    $prov = class_exists('HMT_Registry') ? HMT_Registry::province($city) : null;
    if (is_array($prov) && isset($prov['homepage']['story_media']) && is_array($prov['homepage']['story_media'])) {
        return hmth_shared_story_media_url($prov, $key);
    }
    $img = ($topic !== '' && class_exists('HMT_Registry')) ? HMT_Registry::card_url($city, $topic) : '';
    if ($img === '' && class_exists('HMT_Registry')) { $img = HMT_Registry::card_url($city, 'home'); }
    if ($img === '' && class_exists('HMT_IP_Motion_City')) { $img = HMT_IP_Motion_City::topic_hero_url($city, 'home', 'tr'); }
    return is_string($img) ? $img : '';
}

/** Panel için 5 gerçek tanıtım fotoğrafı alanı (kapak ayrı bir slot'tur).
 * Yalnız gerçek story renderer'ın kullanıldığı şehirlerde ve ilgili kartın
 * gerçekten render edildiği durumlarda alan üretilir; sıra numarası kimlik
 * olarak kullanılmaz. */
function hmth_story_photo_slots($city, $lang = 'tr') {
    $city = sanitize_key((string) $city);
    if ($city === '') { return array(); }
    $prov = $city !== 'zonguldak' && class_exists('HMT_Registry') ? HMT_Registry::province($city) : null;
    $selected = function_exists('hmth_bulk_home_selected') && hmth_bulk_home_selected($city);
    if ($city !== 'zonguldak' && (!is_array($prov) || (empty($prov['shared_guide']) && !$selected))) { return array(); }
    $prof_tr = is_array($prov) ? (array) ($prov['profile']['tr'] ?? array()) : array();
    $prof_en = is_array($prov) ? (array) ($prov['profile']['en'] ?? array()) : array();
    $body_keys = array('wave' => 'geography', 'mining' => 'history', 'food' => 'gastronomy', 'factory' => 'economy', 'city' => 'life');
    $labels = hmth_story_photo_labels($lang);
    $slots = array();
    if (is_array($prov) && isset($prov['homepage']['story_media']) && is_array($prov['homepage']['story_media'])) {
        foreach (hmth_story_specs_padded($prov, $lang, 7) as $key => $spec) {
            $default = hmth_story_default_photo_url($city, $key);
            if ($default === '') { $default = hmth_story_photo_override_url($city, $key); }
            // A missing default is not a reason to hide the slot: the panel can add one.
            $slots[] = array('id' => 'hmth-story-' . $key, 'label' => $spec[1], 'default_url' => $default);
        }
        return $slots;
    }
    foreach (hmth_story_photo_ids() as $key) {
        if ($city !== 'zonguldak') {
            // hmth_profile_shared yalnız profil gövdesi dolu kartı basar; panel aynısını listeler.
            $prof = $lang === 'en' ? $prof_en : $prof_tr;
            if (trim((string) ($prof[$body_keys[$key]] ?? '')) === '') { continue; }
        }
        $default = hmth_story_default_photo_url($city, $key);
        $slots[] = array('id' => 'hmth-story-' . $key, 'label' => (string) ($labels[$key] ?? $key), 'default_url' => $default);
    }
    return $slots;
}

/** Kullanıcının merkezî seçimi; panel ile aynı kalıcı anahtar üzerinden okunur. */
function hmth_story_photo_override_url($city, $key) {
    if (!function_exists('hmt_dc_cm_section_store_value') || !function_exists('hmt_dc_cm_ctx_gallery') || !function_exists('hmt_dc_cm_editorial_key')) { return ''; }
    $city = sanitize_key((string) $city);
    $key = sanitize_key((string) $key);
    if ($city === '' || $key === '') { return ''; }
    $store_key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_gallery($city, 'hmth-story-' . $key));
    if ($store_key === '') { return ''; }
    $id = (int) hmt_dc_cm_section_store_value('home_gallery', $city, 'home', $store_key);
    if ($id < 1) { return ''; }
    $valid = function_exists('hmt_dc_cm_is_valid_media') ? hmt_dc_cm_is_valid_media($id) : wp_attachment_is_image($id);
    if (!$valid) { return ''; }
    $url = wp_get_attachment_image_url($id, 'large');
    return is_string($url) && $url !== '' ? $url : '';
}

/** Onaylı statik Zonguldak profiline merkezî seçimleri uygular (seçim yoksa dokunmaz). */
function hmth_profile_apply_media_overrides($html, $city) {
    $labels = hmth_story_photo_labels('tr');
    $city_name = (string) $city === 'zonguldak' ? 'Zonguldak' : ucfirst((string) $city);
    foreach (hmth_story_photo_ids() as $key) {
        $url = hmth_story_photo_override_url($city, $key);
        if ($url === '') { continue; }
        $alt = $city_name . ' — ' . (string) ($labels[$key] ?? $key);
        $html = preg_replace(
            '~(id="hmth-story-' . $key . '"[^>]*>\s*<figure class="hmth-story-photo"><img src=")[^"]*(" alt=")[^"]*(")~',
            '${1}' . esc_url($url) . '${2}' . esc_attr($alt) . '${3}',
            $html, 1, $count
        );
    }
    return $html;
}

function hmth_profile_html(){
$uploads = wp_get_upload_dir();
$base = esc_url(trailingslashit($uploads['baseurl']));
$html = <<<HMT_PROFILE_HTML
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
return hmth_profile_apply_media_overrides($html, 'zonguldak');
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
        // Merkezî seçim varsa eski fotoğrafın EN açıklaması taşınmaz;
        // yeni görsel için dile özgü nötr alt metin kullanılır.
        $alt_en = hmth_story_photo_override_url('zonguldak', $key) !== ''
            ? 'Zonguldak — ' . $labels[0]
            : $labels[1];
        $photo = preg_replace('~\balt="[^"]*"~', 'alt="'.esc_attr($alt_en).'"', $figure[0], 1);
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
 * The first seven slots in the panel order are the priority photo stories.
 * Ordering is the selection mechanism; no extra data or city rule is added.
 */
function hmth_priority_story_keys($prov, $lang, $limit = 7) {
    $keys = array_keys(hmth_shared_story_specs($prov, $lang));
    return array_slice($keys, 0, max(1, (int) $limit));
}

/**
 * Shared home profile renderer using province registry data & city media.
 */
function hmth_profile_shared($city, $lang, $prov, $raw_profile = '') {
    $en = $lang === 'en';
    $city_name = $prov[$lang] ?? ucfirst($city);
    $hp = (array) ($prov['homepage'] ?? array());
    $prof = (array) ($prov['profile'][$lang] ?? array());
    $norm = static function ($text) {
        $text = function_exists('remove_accents') ? remove_accents((string) $text) : (string) $text;
        return strtolower(preg_replace('/\s+/u', ' ', trim($text)));
    };
    // The city's own saved introduction; no generated district list.
    $lead = trim((string) ($hp['intro'][$lang] ?? ''));
    $cover_copy = $hp['local_fields']['hero'] ?? $hp['legacy_home_hero'] ?? '';
    if ($lead!=='' && $norm($lead)===$norm($cover_copy)) $lead='';
    $section_title = trim((string) ($hp['heading'][$lang] ?? ''));
    $specs = hmth_story_specs_padded($prov, $lang, 7);
    $explicit_media = isset($hp['story_media']) && is_array($hp['story_media']);
    $seen_text = array();
    if ($lead !== '') { $seen_text[$norm($lead)] = true; }
    $fixed_cards = array();
    // Preserve panel order within each group, starting text on a fresh row.
    $extra_groups = array('photo' => array(), 'text' => array());
    $index = 0;
    foreach ($specs as $style_key => $spec) {
        $index++;
        $is_fixed = $index <= 7;
        list($pkey, $kicker, $heading, $media_topic) = $spec;
        $heading = trim((string) ($hp['local_fields']['story_'.$style_key.'_title'] ?? '')) ?: $heading;
        $body = trim((string) ($hp['local_fields']['story_'.$style_key.'_body'] ?? $prof[$pkey] ?? ''));
        $official = trim((string) ($hp['local_fields']['story_'.$style_key.'_official'] ?? ''));
        if ($official !== '' && (!preg_match('~^https://~i', $official) || !filter_var($official, FILTER_VALIDATE_URL))) { $official = ''; }
        $img_url = hmth_local_image($hp['local_fields'] ?? array(),'story_'.$style_key.'_image') ?: hmth_story_photo_override_url($city, $style_key);
        if ($img_url === '' && !empty($hp['legacy_story_images'][$style_key])) { $img_url = $hp['legacy_story_images'][$style_key]; }
        if ($img_url !== '') {
            $img_alt = $city_name . ' — ' . $kicker;
        } elseif ($explicit_media) {
            $img_url = hmth_shared_story_media_url($prov, $style_key);
            $img_alt = (string) ($hp['story_media'][$style_key]['alt'][$lang] ?? ($city_name . ' — ' . $kicker));
        } else {
            $img_url = $media_topic && class_exists('HMT_Registry') ? HMT_Registry::card_url($city, $media_topic) : '';
            $img_alt = (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_alt'))
                ? HMT_Registry::card_alt($city, $media_topic, $lang) : '';
            if ($img_alt === '') { $img_alt = $city_name . ' — ' . $kicker; }
        }
        if (($hp['local_fields']['story_'.$style_key.'_image'] ?? '')==='hidden' || !esc_url($img_url)) $img_url='';
        $duplicate = $body !== '' && isset($seen_text[$norm($body)]);
        if ($body !== '' && !$duplicate) { $seen_text[$norm($body)] = true; }
        if ($duplicate) { $body = ''; }
        $paragraphs = '';
        foreach (preg_split('/\R\s*\R/u', $body) ?: array($body) as $para) {
            $para = trim($para);
            if ($para !== '') { $paragraphs .= '<p>' . esc_html($para) . '</p>'; }
        }
        $visual_style = array('culture' => 'food', 'climate' => 'wave', 'architecture' => 'mining')[$style_key] ?? $style_key;
        $empty = $heading === '' && $body === '' && $img_url === '' && $official === '';
        // Display text must not change image ownership, alt text or grouping.
        $caption = $kicker;
        if ($kicker === ($en ? 'City guide' : 'Şehir rehberi')) {
            $caption = $hp['local_fields']['story_default_kicker'] ?? $kicker;
        }
        $caption = $hp['local_fields']['story_'.$style_key.'_kicker'] ?? ($empty ? '' : $caption);
        $card = array('key' => $style_key, 'kicker' => $caption, 'heading' => $heading,
            'paragraphs' => $paragraphs, 'image' => $img_url, 'alt' => $img_alt, 'style' => $visual_style,
            'official' => $official, 'empty' => $empty);
        if ($is_fixed) { $fixed_cards[] = $card; }
        elseif (!$empty) { $extra_groups[$img_url !== '' ? 'photo' : 'text'][] = $card; }
    }
    $photo_html = '';
    foreach ($fixed_cards as $card) {
        // Seven cards always exist, even with every field empty.
        $photo_html .= '<article class="hmtip__profilecard hmtmotion__story hmth-story hmth-story--' . esc_attr($card['style'])
            . ' hmth-story--fixed' . ($card['empty'] ? ' is-empty' : '') . '" id="hmth-story-' . esc_attr($card['key']) . '" data-fixed="1">'
            . '<figure class="hmth-story-photo' . ($card['image'] === '' ? ' hmth-story-photo--empty' : '') . '"' . ($card['image'] === '' ? ' aria-hidden="true"' : '') . '>'
            . ($card['image'] !== '' ? '<img src="' . esc_url($card['image']) . '" alt="' . esc_attr($card['alt']) . '" loading="lazy" decoding="async">' : '')
            . '<span class="hmth-story-photo-decor" aria-hidden="true"></span></figure>'
            . '<div class="hmth-story-copy">'
            . ($card['kicker'] !== '' ? '<span class="hmtmotion__story-label hmth-story-kicker">' . esc_html($card['kicker']) . '</span>' : '')
            . ($card['heading'] !== '' ? '<h3>' . esc_html($card['heading']) . '</h3>' : '')
            . $card['paragraphs']
            . ($card['official'] !== '' ? '<p class="hmth-story-official"><a href="' . esc_url($card['official']) . '" target="_blank" rel="noopener noreferrer">'
                . esc_html($en ? 'Official website' : 'Resmî internet sitesi') . ' ↗</a></p>' : '')
            . '</div></article>';
    }
    $plain_html = '';
    foreach ($extra_groups as $kind => $extra_cards) {
        if (!$extra_cards) continue;
        $plain_html .= '<div class="hmth-plain-grid" data-story-group="' . $kind . '">';
        foreach ($extra_cards as $card) {
            $plain_html .= '<article class="hmth-plain-card hmth-plain-card--' . esc_attr($card['style']) . '" id="hmth-story-' . esc_attr($card['key']) . '">'
                . ($card['image'] !== '' ? '<figure class="hmth-plain-thumb"><img src="' . esc_url($card['image']) . '" alt="' . esc_attr($card['alt']) . '" loading="lazy" decoding="async"></figure>' : '')
                . ($card['kicker'] !== '' ? '<span class="hmtmotion__story-label hmth-story-kicker">' . esc_html($card['kicker']) . '</span>' : '')
                . ($card['heading'] !== '' ? '<h3>' . esc_html($card['heading']) . '</h3>' : '')
                . '<div class="hmth-plain-body">' . $card['paragraphs'] . '</div>'
                . ($card['official'] !== '' ? '<p class="hmth-story-official"><a href="' . esc_url($card['official']) . '" target="_blank" rel="noopener noreferrer">'
                    . esc_html($en ? 'Official website' : 'Resmî internet sitesi') . ' ↗</a></p>' : '')
                . '</article>';
        }
        $plain_html .= '</div>';
    }
    $extra_intro = '';
    $population = (string) ($hp['local_fields']['intro_detail'] ?? $hp['facts']['population']['text'][$lang] ?? '');
    if ($population !== '' && $population !== $lead) {
        $extra_intro = '<p class="hmtmotion__lead">' . esc_html($population) . '</p>';
    }
    return '<section id="hmtip-profile" class="hmtip__profile hmth-home-profile"'.($section_title!=='' ? ' aria-labelledby="hmth-profile-title"' : '').'>'
        . '<div class="hmth-profile-intro"><span class="hmth-profile-decor" aria-hidden="true"></span>'
        . ($section_title!=='' ? '<h2 id="hmth-profile-title" class="hmtip__sectiontitle hmth-profile-title">' . esc_html($section_title) . '</h2>' : '')
        . ($lead !== '' ? '<p class="hmtmotion__lead">' . esc_html($lead) . '</p>' : '') . $extra_intro . '</div>'
        . '<div class="hmth-stories">' . $photo_html . '</div>' . $plain_html . hmth_shared_profile_video($hp, $lang) . '</section>';
}
