<?php
/*
Plugin Name: Hello My Turkiye
Description: Hello My Turkiye ana sayfa, 81 il keşif ve tatil planı arayüzü.
Version: 1.0.0
Author: Hello My Turkiye
*/
if (!defined('ABSPATH')) exit;

define('HMT_PATH', plugin_dir_path(__FILE__));
define('HMT_URL', plugin_dir_url(__FILE__));

function hmt_enqueue() {
    wp_enqueue_style('hmt-style', HMT_URL.'assets/style.css', array(), '1.0.0');
    wp_enqueue_script('hmt-script', HMT_URL.'assets/app.js', array(), '1.0.0', true);
}
add_action('wp_enqueue_scripts','hmt_enqueue');

function hmt_admin_menu() {
    add_options_page('Hello My Turkiye','Hello My Turkiye','manage_options','hello-my-turkiye','hmt_settings');
}
add_action('admin_menu','hmt_admin_menu');

function hmt_settings() {
    if (!current_user_can('manage_options')) return;
    if (isset($_POST['hmt_map_shortcode'])) {
        check_admin_referer('hmt_save');
        update_option('hmt_map_shortcode', sanitize_text_field(wp_unslash($_POST['hmt_map_shortcode'])));
        echo '<div class="updated"><p>Ayarlar kaydedildi.</p></div>';
    }
    $map = get_option('hmt_map_shortcode','');
    ?>
    <div class="wrap">
      <h1>Hello My Turkiye</h1>
      <p>Mevcut HTML5 Maps eklentinizin Türkiye haritası shortcode'unu aşağıya yazın.</p>
      <form method="post">
        <?php wp_nonce_field('hmt_save'); ?>
        <input type="text" name="hmt_map_shortcode" value="<?php echo esc_attr($map); ?>" class="regular-text" placeholder='[html5map id="1"]'>
        <p><button class="button button-primary">Kaydet</button></p>
      </form>
      <p>Ana sayfada haritayı göstermek için sayfaya <code>[hello_my_turkiye]</code> ekleyin.</p>
    </div>
    <?php
}

$cities = array(
'Adana','Adıyaman','Afyonkarahisar','Ağrı','Amasya','Ankara','Antalya','Artvin','Aydın','Balıkesir',
'Bilecik','Bingöl','Bitlis','Bolu','Burdur','Bursa','Çanakkale','Çankırı','Çorum','Denizli',
'Diyarbakır','Düzce','Edirne','Elazığ','Erzincan','Erzurum','Eskişehir','Gaziantep','Giresun','Gümüşhane',
'Hakkâri','Hatay','Iğdır','Isparta','İstanbul','İzmir','Kahramanmaraş','Karabük','Karaman','Kars',
'Kastamonu','Kayseri','Kilis','Kırıkkale','Kırklareli','Kırşehir','Kocaeli','Konya','Kütahya','Malatya',
'Manisa','Mardin','Mersin','Muğla','Muş','Nevşehir','Niğde','Ordu','Osmaniye','Rize',
'Sakarya','Samsun','Siirt','Sinop','Sivas','Şanlıurfa','Şırnak','Tekirdağ','Tokat','Trabzon',
'Tunceli','Uşak','Van','Yalova','Yozgat','Zonguldak'
);

function hmt_home_shortcode() {
    global $cities;
    ob_start();
    $map_shortcode = get_option('hmt_map_shortcode','');
    ?>
    <div class="hmt">
      <header class="hmt-header">
        <div class="hmt-logo"><span class="hmt-pin">♥</span><span>Hello My <b>Turkiye</b></span><small>Türkiye'yi keşfetmenin yeni yolu</small></div>
        <nav>
          <a href="#hmt-home">Ana Sayfa</a><a href="#hmt-cities">81 İl Keşfet</a><a href="#hmt-plan">Tatil Planı</a><a href="#hmt-business">İşletme Rehberi</a><a href="#hmt-ad">Reklam</a><a href="#hmt-about">Hakkımızda</a>
        </nav>
      </header>

      <section class="hmt-hero" id="hmt-home">
        <div class="hmt-hero-copy">
          <div class="eyebrow">🇹🇷 TÜRKİYE'NİN 81 İLİ</div>
          <h1>Türkiye'yi keşfet.<br><span>Şehri yaşa.</span></h1>
          <p>Şehirleri keşfet, en iyi yerleri bul, lezzetleri tat, konaklama ve ulaşım bilgilerine ulaş.</p>
          <div class="hmt-search"><input id="hmt-search" placeholder="Hangi ili arıyorsunuz?"><button onclick="hmtSearch()">⌕</button></div>
          <div class="hmt-quick"><a href="#hmt-business">🏨 Otel</a><a href="#hmt-business">🍴 Restoran</a><a href="#hmt-cities">📍 Gezilecek Yer</a><a href="#hmt-business">🚗 Ulaşım</a><a href="#hmt-business">🏭 Sanayi</a><a href="#hmt-business">🎓 Eğitim</a><a href="#hmt-business">🏥 Sağlık</a></div>
        </div>
        <div class="hmt-map">
          <?php
          if ($map_shortcode) echo do_shortcode($map_shortcode);
          else echo '<div class="hmt-map-placeholder"><strong>Türkiye 81 İl Haritası</strong><span>Mevcut HTML5 Maps shortcode\'unu Ayarlar → Hello My Turkiye bölümünden ekleyin.</span></div>';
          ?>
        </div>
      </section>

      <section class="hmt-cats">
        <a><b>🏔️ KEŞFET</b><span>Doğa, tarih, kültür, turizm</span></a>
        <a><b>🍽️ YE</b><span>Restoran, kahvaltı, yöresel lezzetler</span></a>
        <a><b>🛏️ KAL</b><span>Otel, pansiyon, konaklama</span></a>
        <a><b>🏙️ YAŞA</b><span>Nüfus, eğitim, sağlık, ulaşım</span></a>
        <a><b>🏭 İŞ & SANAYİ</b><span>Fabrika, OSB, şirketler, üretim</span></a>
      </section>

      <section class="hmt-grid" id="hmt-plan">
        <div class="hmt-main">
          <h2>⭐ Öne Çıkan Şehirler</h2>
          <div class="hmt-city-cards">
            <?php foreach (array('İstanbul','Kapadokya / Nevşehir','Antalya','Trabzon','Düzce') as $city): ?>
              <article class="hmt-city-card"><div class="hmt-photo"></div><div><b>📍 <?php echo esc_html($city); ?></b><p>Tarih, doğa, lezzet ve keşif</p></div></article>
            <?php endforeach; ?>
          </div>
          <h2>🗓️ Tatil Planı Önerileri</h2>
          <div class="hmt-plans">
            <article><div class="hmt-photo"></div><b>3 Günlük Kapadokya</b><span>👨‍👩‍👧 Aile · Orta Bütçe</span></article>
            <article><div class="hmt-photo"></div><b>2 Günlük Sapanca</b><span>👫 Arkadaş · Orta Bütçe</span></article>
            <article><div class="hmt-photo"></div><b>1 Günlük Abant</b><span>❤️ Çift · Uygun Fiyat</span></article>
          </div>
        </div>

        <aside class="hmt-planner">
          <h2>📅 Tatil Planı Oluştur</h2>
          <p>Şehrini ve tatil tarzını seç, sana özel günlük plan hazırlayalım.</p>
          <label>Hangi şehirde tatil yapmak istiyorsun?
            <select id="hmt-city"><?php foreach($cities as $c) echo '<option>'.esc_html($c).'</option>'; ?></select>
          </label>
          <label>Kaç günlük tatil planlıyorsun?
            <select id="hmt-days"><option>1 Gün</option><option>2 Gün</option><option>3 Gün</option><option>4 Gün</option><option>5 Gün</option><option>7 Gün</option></select>
          </label>
          <label>Kiminle seyahat ediyorsun?
            <select><option>Aile</option><option>Çift</option><option>Arkadaş</option><option>Tek</option></select>
          </label>
          <label>Bütçe aralığın nedir?
            <select><option>Ekonomik</option><option>Orta</option><option>Konforlu</option><option>Lüks</option></select>
          </label>
          <div class="hmt-checks"><label><input type="checkbox" checked> Doğa</label><label><input type="checkbox"> Tarih</label><label><input type="checkbox"> Deniz</label><label><input type="checkbox"> Yemek</label><label><input type="checkbox"> Eğlence</label><label><input type="checkbox"> Dinlenme</label></div>
          <button onclick="hmtCreatePlan()">✈️ Tatil Planımı Oluştur</button>
        </aside>
      </section>

      <section class="hmt-plan-result" id="hmt-result"></section>

      <section class="hmt-bottom" id="hmt-business">
        <div><h2>📍 Popüler Yerler</h2><p>Gezilecek yerler, oteller, restoranlar ve yerel işletmeler.</p></div>
        <div class="hmt-adbox" id="hmt-ad"><b>Sen de işletmeni tanıt!</b><span>Restoran, otel, turizm, fabrika, mağaza ve daha fazlası.</span><button>📢 Reklam Ver</button></div>
        <div class="hmt-searches"><b>🔥 Çok Arananlar</b><ol><li>Düzce gezilecek yerler</li><li>Antalya otelleri</li><li>Kapadokya tatil planı</li><li>İstanbul restoranları</li><li>Bodrum plajları</li></ol></div>
      </section>

      <footer id="hmt-about"><b>🧭 81 İl</b><span>Türkiye'nin tüm şehirleri</span><b>🏢 Binlerce İşletme</b><span>Otel, restoran, turizm, sanayi</span><b>👥 Milyonlarca Bilgi</b><span>Sana özel rehber, harita, plan</span></footer>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('hello_my_turkiye','hmt_home_shortcode');
