<?php
/**
 * Plugin Name: HMT Zonguldak — 15 Ana Konu Hastane Demo
 * Description: Sadece Zonguldak ?hmt_konu=hospital adresinde koyu zeminli ve motifi 15 ana konu prototipi. Mevcut hospitalS / health / diğer konulara dokunmaz.
 * Version: 0.1.5
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }

function hmt15_demo_is_target(): bool {
    if (is_admin() || !is_page(6984)) return false;
    if (!isset($_GET['hmt_konu']) || is_array($_GET['hmt_konu'])) return false;
    return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'hospital';
}
add_action('wp_enqueue_scripts', function () {
    if (hmt15_demo_is_target()) {
        wp_enqueue_style('hmt15-hospital-preview', plugin_dir_url(__FILE__) . 'assets/demo.css', array(), '0.1.5');
    }
}, 25);
add_filter('pre_do_shortcode_tag', function ($pre, $tag, $attr) {
    if ($tag !== 'hmt_integrated_province' || !hmt15_demo_is_target()) return $pre;
    if (!is_array($attr) || ($attr['province'] ?? '') !== 'zonguldak') return $pre;
    return hmt15_demo_render();
}, 9, 3);
add_filter('wp_robots', function ($robots) {
    if (hmt15_demo_is_target()) { $robots['noindex'] = true; $robots['nofollow'] = true; }
    return $robots;
}, 30);

function hmt15_demo_motif(string $slug): string {
    // Fixed, site-authored decorative vector motifs. No remote media or icon library.
    $drawings = array(
      'places' => '<path d="m3 19 6-11 4 6 3-4 5 9H3Z"/><path d="m8 9 2-4 2 4"/><path d="M3 22h18"/>',
      'holiday_planner' => '<circle cx="12" cy="12" r="9"/><path d="m15.7 8.3-2.2 5.2-5.2 2.2 2.2-5.2 5.2-2.2Z"/><path d="m12 2 0 2m0 16v2m10-10h-2M4 12H2"/>',
      'events' => '<path d="m12 2 1.9 6.1L20 10l-6.1 1.9L12 18l-1.9-6.1L4 10l6.1-1.9L12 2Z"/><path d="m19 16 1 2.3L22 19l-2 1-1 2-1-2-2-1 2-.7L19 16ZM4 2l.8 2.2L7 5l-2.2.8L4 8l-.8-2.2L1 5l2.2-.8L4 2Z"/>',
      'restaurants' => '<path d="M4 3v8m4-8v8M2 3v5a4 4 0 0 0 8 0V3M6 11v10"/><path d="M19 21V3c-6 0-6 9-6 12h6"/>',
      'accommodation' => '<path d="M3 21V8M21 21V8M3 17h18v4M3 11h18v6H3z"/><path d="M6 7h5a2 2 0 0 1 2 2v2H4V9a2 2 0 0 1 2-2ZM15 7h3a2 2 0 0 1 2 2v2h-7V9a2 2 0 0 1 2-2Z"/>',
      'beaches' => '<path d="M2 8c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2"/><path d="M2 14c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2"/><path d="M2 20c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2"/>',
      'transport' => '<rect x="5" y="3" width="14" height="16" rx="3"/><path d="M5 11h14M8 19v2m8-2v2M9 15h.01M15 15h.01M8 7h8"/>',
      'history' => '<path d="M3 10h18M5 10V6l7-4 7 4v4M5 21v-2h14v2M7 10v9m5-9v9m5-9v9M2 22h20"/>',
      'shopping' => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/><path d="m10 15 2 2 3-4"/>',
      'education' => '<path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11.5V17c4 3 8 3 12 0v-5.5M22 9v7"/>',
      'health' => '<path d="M20.8 5.6a5.2 5.2 0 0 0-7.3 0L12 7.1l-1.5-1.5a5.2 5.2 0 0 0-7.3 7.4L12 21l8.8-8a5.2 5.2 0 0 0 0-7.4Z"/><path d="M3.8 13H8l2-4 3 8 2-4h5.2"/>',
      'economy' => '<path d="M3 21V10l6 3V9l6 4V6l6 4v11H3Z"/><path d="M7 17h2m3 0h2m3 0h2M6 3h2"/>',
      'municipality' => '<path d="M3 21h18M5 21V6h14v15M9 6V3h6v3M8 10h2m4 0h2M8 14h2m4 0h2M10 21v-4h4v4"/>',
      'sports' => '<path d="M8 4h8v8a4 4 0 0 1-8 0V4Z"/><path d="M8 6H4v3a4 4 0 0 0 4 4m8-7h4v3a4 4 0 0 1-4 4m-4 3v4m-5 1h10"/>',
      'about' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01M4 12h2m12 0h2"/>',
    );
    $paths = $drawings[$slug] ?? $drawings['about'];
    return '<svg class="hmt15-demo__svg" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
}

function hmt15_demo_render(): string {
    $cards = array(
        array('places', 'Gezilecek Yerler', 'Doğa ve keşif'),
        array('holiday_planner', 'Tatil Planlayıcı', 'Rotanı oluştur'),
        array('events', 'Etkinlik & Deneyimler', 'Şehirde yaşam'),
        array('restaurants', 'Restoranlar', 'Yerel lezzetler'),
        array('accommodation', 'Konaklama', 'Konforlu duraklar'),
        array('beaches', 'Deniz & Plajlar', 'Karadeniz kıyıları'),
        array('transport', 'Ulaşım', 'Yolculuk rehberi'),
        array('history', 'Tarih & Kültür', 'Kentin mirası'),
        array('shopping', 'Alışveriş', 'Çarşı ve pazarlar'),
        array('education', 'Eğitim', 'Okul ve üniversite'),
        array('health', 'Sağlık & Yaşam', 'Sağlık rehberine git'),
        array('economy', 'Ekonomi & OSB', 'Üretim ve sanayi'),
        array('municipality', 'Belediyecilik & Projeler', 'Kent hizmetleri'),
        array('sports', 'Spor', 'Tesis ve etkinlikler'),
        array('about', 'Hakkında', 'Şehri yakından tanı'),
    );
    $home = home_url('/sehirler/zonguldak/');
    ob_start(); ?>
    <!-- HMT15 isolated hospital preview 0.1.5 cream shell / burgundy text / ornate cards / zero img -->
    <div id="hmt15-hospital-demo" class="hmt15-demo">
      <header class="hmt15-demo__hero">
        <div class="hmt15-demo__hero-crown" aria-hidden="true">✦ <span>✧</span> ✦</div>
        <span class="hmt15-demo__eyebrow">KEŞFETMEYE DEVAM ET</span>
        <h1><span>Zonguldak</span> Rehberini Keşfet</h1>
        <p>Karadeniz’in kıyısından kentin yaşamına uzanan <strong>15 ana konu</strong> — merak ettiğin rehberi seç.</p>
        <div class="hmt15-demo__hero-divider" aria-hidden="true"><i></i><span>◆</span><i></i></div>
      </header>
      <div class="hmt15-demo__ribbon"><span aria-hidden="true">✧</span> ZONGULDAK’IN 15 ANA REHBERİ <span aria-hidden="true">✧</span></div>
      <nav class="hmt15-demo__cards" aria-label="Zonguldak 15 ana konu">
        <?php foreach ($cards as $i => $item):
            list($slug,$title,$description) = $item;
            $link = add_query_arg('hmt_konu', $slug, $home);
        ?>
          <a class="hmt15-demo__card<?php echo $slug === 'health' ? ' hmt15-demo__card--health' : ''; ?>" href="<?php echo esc_url($link); ?>" aria-label="<?php echo esc_attr($title . ' rehberini aç'); ?>">
            <span class="hmt15-demo__index" aria-hidden="true"><?php echo esc_html(str_pad((string)($i+1), 2, '0', STR_PAD_LEFT)); ?></span>
            <span class="hmt15-demo__flourish" aria-hidden="true">✦</span>
            <span class="hmt15-demo__icon" aria-hidden="true"><?php echo hmt15_demo_motif($slug); ?></span>
            <span class="hmt15-demo__card-info">
              <strong><?php echo esc_html($title); ?></strong>
              <small><?php echo esc_html($description); ?></small>
            </span>
            <span class="hmt15-demo__go" aria-hidden="true">↗</span>
          </a>
        <?php endforeach; ?>
      </nav>
      <footer class="hmt15-demo__footer" aria-label="Rehber özellikleri">
        <div><span aria-hidden="true">✦</span><b>15 Ana Konu</b><small>Tek şehir, bütün keşifler</small></div>
        <div><span aria-hidden="true">◇</span><b>Yerel Rehber</b><small>Zonguldak’a özel içerikler</small></div>
        <div><span aria-hidden="true">✧</span><b>Keşfetmeye Devam</b><small>İlgilendiğin konuya geç</small></div>
      </footer>
      <p class="hmt15-demo__note">Yalnızca tasarım denemesi · Sağlık alt konularına “Sağlık &amp; Yaşam” üzerinden ulaşılır.</p>
    </div>
    <?php return ob_get_clean();
}
