<?php
/**
 * Plugin Name: HMT Zonguldak Gezilecek Yerler Veri Köprüsü
 * Description: v51 arşivinden yalnız 42 gezi kaydı ve 42 görsel. Core, banner, Tatil Planlayıcı ve diğer şehirleri değiştirmez.
 * Version: 1.4.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
function hmt_places_data_bridge_cards() {
    $lang = function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
    $en = $lang === 'en';
    $path = plugin_dir_path(__FILE__) . 'places.json';
    if (!is_readable($path)) return '';
    $src = json_decode(file_get_contents($path), true);
    if (!is_array($src) || !isset($src['records']) || count($src['records']) !== 42) return '';
    $base = plugin_dir_url(__FILE__) . 'assets/';
    $cats_en = [ 'museum'=>'Museum', 'cave'=>'Cave', 'history'=>'History', 'coast'=>'Coast', 'nature'=>'Nature', 'culture'=>'Culture' ];
    $cats = [ 'museum'=>'Müze', 'cave'=>'Mağara', 'history'=>'Tarih', 'coast'=>'Sahil', 'nature'=>'Doğa', 'culture'=>'Kültür' ];
    ob_start(); ?>
    <section class="hmtplaces42" id="hmt-places-42" lang="<?php echo esc_attr($lang); ?>" aria-label="<?php echo esc_attr($en ? 'Places to visit in Zonguldak' : 'Zonguldak gezilecek yerler'); ?>">
      <div class="hmtplaces42__intro">
        <span class="hmtplaces42__kicker"><?php echo esc_html($en ? 'ZONGULDAK · DISCOVERY GUIDE' : 'ZONGULDAK · KEŞİF REHBERİ'); ?></span>
        <h2><?php echo esc_html($en ? '42 places to visit' : 'Gezilecek 42 yer'); ?></h2>
        <p><?php echo esc_html($en ? 'Explore stops from mining heritage and ancient cities to caves and coastal walks. Read why each place matters and open directions.' : 'Madencilik mirasından antik kentlere, mağaralardan kıyı yürüyüşlerine uzanan duraklar. Her noktada neden görülmeye değer olduğunu okuyun ve konumuna yol tarifi alın.'); ?></p>
      </div>
      <div class="hmtplaces42__selection" id="hmtplaces42-selection" aria-live="polite" hidden>
        <strong id="hmtplaces42-selection-title"><?php echo esc_html($en?'Selected places':'Seçilen yerler'); ?></strong>
        <div id="hmtplaces42-selected-items" class="hmtplaces42__selected-items"></div>
        <div class="hmtplaces42__selection-actions">
          <button type="button" id="hmtplaces42-copy-route" class="hmtplaces42__smallbutton"><?php echo esc_html($en?'Copy my selection':'Seçimimi kopyala'); ?></button>
          <a id="hmtplaces42-planner-link" class="hmtplaces42__smallbutton" href="<?php echo esc_url(function_exists('hmt_g15_canonical') ? hmt_g15_canonical('holiday_planner') : add_query_arg('hmt_konu','holiday_planner',get_permalink($en?6985:6984))); ?>"><?php echo esc_html($en?'Open Holiday Planner':'Tatil Planlayıcıya Git'); ?> ↗</a>
          <button type="button" id="hmtplaces42-clear" class="hmtplaces42__smallbutton"><?php echo esc_html($en?'Clear list':'Listeyi temizle'); ?></button>
        </div>
        <p class="hmtplaces42__selection-note"><?php echo esc_html($en?'Your selections are stored in this browser. The planner link opens the existing tool; automatic transfer is not yet enabled.':'Seçtiğin yerler bu tarayıcıda saklanır. Tatil Planlayıcı bağlantısı mevcut planlayıcıyı açar; seçimin otomatik olarak planlayıcıya aktarılması henüz etkin değildir.'); ?></p>
      </div>
      <div class="hmtplaces42__grid">
      <?php foreach ($src['records'] as $i => $r):
        $id = isset($r['id']) ? $r['id'] : '';
        if (!preg_match('/^ZNG-POI-\d{3}$/', $id)) continue;
        $name = (string)($r['name'] ?? ''); $district=(string)($r['district']??'');
        $description=(string)($en ? ($r['description_en'] ?? '') : ($r['description_tr'] ?? ''));
        if (trim($description)==='') $description=$en?'English description is being prepared.':'Açıklama hazırlanıyor.';
        $cat=(string)($r['category']??'');
        $type= $en ? ($cats_en[$cat] ?? 'Discovery') : ($cats[$cat] ?? 'Keşif');
        $approx_km=isset($r['distance_from_zonguldak_center_km_approx']) ? (int)$r['distance_from_zonguldak_center_km_approx'] : 0;
        $museum_status=(string)($r['museum_pass']??'');
        $museum_link=(string)($r['admission_url']??'');
        $image = $base . rawurlencode($id) . '.webp';
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', Zonguldak, Türkiye');
      ?>
      <article class="hmtplaces42__card" data-place-id="<?php echo esc_attr($id); ?>" data-place-name="<?php echo esc_attr($name); ?>" data-place-district="<?php echo esc_attr($district); ?>" data-place-map="<?php echo esc_url($map); ?>" id="hmt-place-<?php echo esc_attr($id); ?>" style="--place-row:<?php echo (int)floor($i/3); ?>">
        <div class="hmtplaces42__picture">
          <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($en?'Illustrative travel image for '.$name:$name.' için hazırlanmış temsili gezi görseli'); ?>" loading="lazy" decoding="async" width="900" height="600">
          <span class="hmtplaces42__note"><?php echo esc_html($en?'Illustrative image':'Temsili görsel'); ?></span>

        </div>
        <div class="hmtplaces42__body">
          <div class="hmtplaces42__meta"><span><?php echo esc_html($type); ?></span><span><?php echo esc_html($district); ?></span></div>
          <h3><?php echo esc_html($name); ?></h3>
          <p><?php echo esc_html($description); ?></p>
          <?php if ($approx_km > 0): ?>
          <div class="hmtplaces42__distance" aria-label="<?php echo esc_attr($en?'Approximate distance from central Zonguldak':'Zonguldak merkezden yaklaşık uzaklık'); ?>"><span aria-hidden="true">📍</span> <?php echo esc_html($en?'Approximately ':'Zonguldak Merkez’den yaklaşık '); ?><strong><?php echo (int)$approx_km; ?> km</strong></div>
          <?php endif; ?>
          <?php if (in_array($museum_status,['yes','free'],true) && filter_var($museum_link,FILTER_VALIDATE_URL)): ?>
          <a class="hmtplaces42__official" href="<?php echo esc_url($museum_link); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($en ? ($museum_status==='yes' ? 'Museum Pass / Official information' : 'Free admission / Official information') : ($museum_status==='yes' ? 'MüzeKart / Resmî Bilgi' : 'Ücretsiz Giriş / Resmî Bilgi')); ?> ↗</a>
          <?php endif; ?>
          <div class="hmtplaces42__actions">
            <a class="hmtplaces42__map" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($en?'Search location on the map':'Konumu haritada ara'); ?>"><?php echo esc_html($en?'Directions':'Yol Tarifi'); ?> <span aria-hidden="true">↗</span></a>
            <button type="button" class="hmtplaces42__add" aria-pressed="false"><span aria-hidden="true">+</span> <?php echo esc_html($en?'Add to trip':'Gezi Planına Ekle'); ?></button>
            <a class="hmtplaces42__share" href="<?php echo esc_url('https://wa.me/?text='.rawurlencode($name.' — '.$district.', Zonguldak'."\n".$map)); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($en?'Share location on WhatsApp':'Konumu WhatsApp ile paylaş'); ?>" title="<?php echo esc_attr($en?'Share via WhatsApp':'WhatsApp ile paylaş'); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.3M8.7 13.3l6.6 4.3"/></svg><span><?php echo esc_html($en?'Share':'Paylaş'); ?></span></a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      </div>
      <p class="hmtplaces42__foot"><?php echo esc_html($en?'Images are illustrative. Distances are approximate regional estimates from central Zonguldak, not navigation measurements. Confirm routes and opening conditions before visiting.':'Görseller temsilidir. Kilometreler Zonguldak şehir merkezinden bölgesel olarak tahmin edilmiş, yuvarlanmış değerlerdir; navigasyon ölçümü değildir. Dağ, orman ve şelale yollarında araçla gidilebilen son noktadan yürüyüş gerekebilir. Yol tarifini ve ziyaret koşullarını gitmeden kontrol edin.'); ?></p>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('hmt_zonguldak_places_42', 'hmt_places_data_bridge_cards');
function hmt_places_data_bridge_styles() {
    if (!hmt_g15_is_target('places')) return;
    $css = '.hmtplaces42__distance{margin:0 0 14px;color:#633e48;background:#faf3f1;padding:10px 11px;border-radius:7px;font-size:12px;line-height:1.45}.hmtplaces42__distance strong{color:#a9192a}.hmtplaces42__official{font-size:12px;line-height:1.4;color:#9b1f2b!important;font-weight:800;margin:0 0 13px;display:inline-block}.hmtplaces42__official:hover{text-decoration:underline!important}.hmtplaces42{margin:35px auto 42px;max-width:1240px;padding:28px 22px;background:#f8f3ee;border:1px solid #e7d5cd;border-radius:20px;box-sizing:border-box;clear:both}.hmtplaces42 *{box-sizing:border-box}.hmtplaces42__intro{margin:0 0 24px}.hmtplaces42__kicker{color:#b21e2b;font-size:12px;font-weight:850;letter-spacing:.14em}.hmtplaces42__intro h2{font:700 clamp(27px,3vw,38px)/1.2 Georgia,serif;color:#3b242e;margin:9px 0}.hmtplaces42__intro p{max-width:840px;color:#5f5456;line-height:1.7;margin:0}.hmtplaces42__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:19px}.hmtplaces42__card{background:#fff;border:1px solid #eadcd6;border-radius:15px;overflow:hidden;box-shadow:0 5px 16px rgba(42,22,26,.055);display:flex;flex-direction:column;min-width:0;transition:transform .2s ease,box-shadow .2s ease}@media(min-width:901px) and (hover:hover){.hmtplaces42__card:nth-child(18n+1):hover,.hmtplaces42__card:nth-child(18n+2):hover,.hmtplaces42__card:nth-child(18n+3):hover{transform:translateY(-7px)}.hmtplaces42__card:nth-child(18n+4):hover,.hmtplaces42__card:nth-child(18n+5):hover,.hmtplaces42__card:nth-child(18n+6):hover{transform:scale(1.025)}.hmtplaces42__card:nth-child(18n+7):hover,.hmtplaces42__card:nth-child(18n+8):hover,.hmtplaces42__card:nth-child(18n+9):hover{box-shadow:0 15px 28px rgba(143,31,50,.20);border-color:#bd5263}.hmtplaces42__card:nth-child(18n+10):hover,.hmtplaces42__card:nth-child(18n+11):hover,.hmtplaces42__card:nth-child(18n+12):hover{transform:translateX(5px)}.hmtplaces42__card:nth-child(18n+13):hover,.hmtplaces42__card:nth-child(18n+14):hover,.hmtplaces42__card:nth-child(18n+15):hover{transform:translateY(-3px);box-shadow:0 18px 32px rgba(42,22,26,.19)}.hmtplaces42__card:nth-child(18n+16):hover,.hmtplaces42__card:nth-child(18n+17):hover,.hmtplaces42__card:nth-child(18n+18):hover{border-color:#b11e30;box-shadow:0 0 0 2px #f6dce0}}}.hmtplaces42__picture{aspect-ratio:3/2;overflow:hidden;position:relative;background:#ddd0c7}.hmtplaces42__picture img{width:100%;height:100%;display:block;object-fit:cover}.hmtplaces42__note{position:absolute;left:10px;bottom:10px;background:rgba(43,32,37,.75);color:white;padding:4px 8px;border-radius:4px;font-size:10px}.hmtplaces42__body{padding:18px;display:flex;flex-direction:column;flex:1}.hmtplaces42__meta{display:flex;justify-content:space-between;gap:8px;font-size:11px;font-weight:750;color:#ac1d2b}.hmtplaces42__body h3{color:#352029!important;font-size:20px!important;line-height:1.3!important;margin:12px 0 8px!important}.hmtplaces42__body p{font-size:13.5px!important;line-height:1.72!important;color:#5e5659!important;margin:0 0 18px!important;flex:1}.hmtplaces42__map{align-self:start;background:#a9192a;color:white!important;text-decoration:none!important;padding:10px 16px;border-radius:7px;font-weight:800;font-size:13px}.hmtplaces42__map:hover{background:#861320}.hmtplaces42__map:focus-visible{outline:3px solid #651d29;outline-offset:3px}.hmtplaces42__foot{font-size:12px;color:#736669;margin:22px 0 0;line-height:1.6}@media(max-width:900px){.hmtplaces42__grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:620px){.hmtplaces42{padding:20px 13px;margin:25px 0;border-radius:12px}.hmtplaces42__grid{grid-template-columns:1fr;gap:16px}}@media(prefers-reduced-motion:reduce){.hmtplaces42__card{transition:none!important;transform:none!important}}';
    wp_register_style('hmt-places-data-bridge', false, [], '1.4.0');
    wp_enqueue_style('hmt-places-data-bridge');
    wp_add_inline_style('hmt-places-data-bridge', $css);
    wp_add_inline_style('hmt-places-data-bridge', '.hmtplaces42__actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:auto}.hmtplaces42__add,.hmtplaces42__smallbutton{font:800 12px/1.4 inherit;cursor:pointer;padding:10px 12px;border:1px solid #a9192a;border-radius:7px;background:#fff;color:#9f1b2b!important;text-decoration:none!important}.hmtplaces42__add[aria-pressed="true"]{background:#f7e6e7}.hmtplaces42__share{position:absolute;right:10px;top:10px;width:36px;height:36px;cursor:pointer;border:0;border-radius:50%;background:#fff;color:#9f1b2b;font-size:19px;font-weight:800;box-shadow:0 2px 8px #0002}.hmtplaces42__share:focus-visible,.hmtplaces42__add:focus-visible,.hmtplaces42__smallbutton:focus-visible{outline:3px solid #b51c2a;outline-offset:2px}.hmtplaces42__selection{border:1px solid #ecd8da;border-radius:12px;padding:15px;margin:0 0 22px;background:white}.hmtplaces42__selection[hidden]{display:none!important}.hmtplaces42__selection-actions,.hmtplaces42__selected-items{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}.hmtplaces42__selected-items span{background:#f9f2f1;border-radius:30px;padding:6px 11px;font-size:12px}.hmtplaces42__selection-note{font-size:12px!important;color:#69595e!important;margin:10px 0 0!important}@media(max-width:620px){.hmtplaces42__actions>*{flex:1;text-align:center}.hmtplaces42__share{width:40px;height:40px}}');

    wp_add_inline_style('hmt-places-data-bridge', <<<'CSS'
/* v1.4: kart sabit; görsel üzerinde satıra özgü hareketler */
.hmtplaces42__card{transform:none!important;transition:border-color .22s ease,box-shadow .22s ease!important}
.hmtplaces42__card:hover{transform:none!important}
.hmtplaces42__picture img{transition:transform .48s cubic-bezier(.2,.7,.2,1),filter .48s ease!important;transform-origin:center;will-change:auto}
@media (hover:hover) and (min-width:901px){
.hmtplaces42__card:nth-child(18n+1):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+2):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+3):hover .hmtplaces42__picture img{transform:scale(1.085)}
.hmtplaces42__card:nth-child(18n+4):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+5):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+6):hover .hmtplaces42__picture img{transform:scale(1.11) rotate(.9deg)}
.hmtplaces42__card:nth-child(18n+7):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+8):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+9):hover .hmtplaces42__picture img{filter:brightness(1.1) saturate(1.14);transform:scale(1.055)}
.hmtplaces42__card:nth-child(18n+10):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+11):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+12):hover .hmtplaces42__picture img{transform:scale(1.1) translateX(-2.8%)}
.hmtplaces42__card:nth-child(18n+13):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+14):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+15):hover .hmtplaces42__picture img{transform:scale(1.09) translateY(-2.8%)}
.hmtplaces42__card:nth-child(18n+16):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+17):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+18):hover .hmtplaces42__picture img{filter:contrast(1.10) saturate(1.15);transform:scale(1.07)}
}
.hmtplaces42__actions{display:flex!important;flex-wrap:nowrap!important;align-items:stretch!important;gap:6px!important;margin-top:auto!important}
.hmtplaces42__actions>.hmtplaces42__map,.hmtplaces42__actions>.hmtplaces42__add,.hmtplaces42__actions>.hmtplaces42__share{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:5px!important;flex:0 1 auto!important;min-width:0!important;min-height:34px!important;padding:7px 9px!important;border-radius:7px!important;font-family:inherit!important;font-size:11px!important;line-height:1.2!important;font-weight:750!important;text-decoration:none!important;white-space:nowrap!important;letter-spacing:0!important;box-shadow:none!important;transform:none!important}
.hmtplaces42__actions>.hmtplaces42__map{background:#a7192b!important;color:#fff!important;border:1px solid #a7192b!important}
.hmtplaces42__actions>.hmtplaces42__add{background:#fff!important;color:#932035!important;border:1px solid #debcc2!important;cursor:pointer!important}
.hmtplaces42__actions>.hmtplaces42__add[aria-pressed=true]{background:#f8e7eb!important;border-color:#a7192b!important;color:#8c1326!important}
.hmtplaces42__actions>.hmtplaces42__add[aria-pressed=false]{background:#fff!important;border-color:#debcc2!important;color:#932035!important}
.hmtplaces42__actions>.hmtplaces42__share{position:static!important;width:auto!important;height:auto!important;background:#f8f3f3!important;color:#762637!important;border:1px solid #e9d8dc!important;font-size:11px!important}
.hmtplaces42__actions>.hmtplaces42__share svg{display:block;flex-shrink:0}
.hmtplaces42__actions>.hmtplaces42__map:hover{background:#861624!important}
.hmtplaces42__actions>.hmtplaces42__add:hover,.hmtplaces42__actions>.hmtplaces42__share:hover{background:#f7e9ec!important}
.hmtplaces42__actions>a:focus-visible,.hmtplaces42__actions>button:focus-visible{outline:2px solid #a7192b!important;outline-offset:2px!important}
@media(max-width:620px){.hmtplaces42__actions>*{flex:0 1 auto!important;text-align:center!important}.hmtplaces42__body{padding:15px!important}}
@media(max-width:360px){.hmtplaces42__actions{gap:4px!important}.hmtplaces42__actions>*{padding:6px!important;font-size:10px!important}.hmtplaces42__share span{display:none}}
@media(prefers-reduced-motion:reduce){.hmtplaces42__picture img{transition:none!important;transform:none!important;filter:none!important}}
CSS
    );
}
add_action('wp_enqueue_scripts', 'hmt_places_data_bridge_styles', 35);

// Append the data-only grid to the existing Zonguldak Gezilecek Yerler guide.
// Deliberately avoids changing Core files, advertising slots, province navigation or other topics.
function hmt_places_data_bridge_attach($html) {
    if (!hmt_g15_is_target('places') || !is_main_query() || !in_the_loop()) return $html;
    if (strpos($html, 'id="hmt-places-42"') !== false) return $html;
    if (strpos($html, 'id="hmtip-topic-guide"') === false) return $html;
    // Insertion is before the existing guide's first topic subsection; all other elements remain intact.
    $needle='<section class="hmtmotion__topic-section"';
    $at=strpos($html, $needle);
    if ($at===false) return $html; // Fail closed if Core changed its template.
    $cards=hmt_places_data_bridge_cards();
    if (!$cards || substr_count($cards, 'class="hmtplaces42__card"') !== 42) return $html;
    return substr($html,0,$at) . $cards . substr($html,$at);
}
add_filter('the_content','hmt_places_data_bridge_attach',19);

function hmt_places_data_bridge_interactions() {
    if (!hmt_g15_is_target('places')) return;
    wp_enqueue_script('hmt-places-interactions', plugin_dir_url(__FILE__) . 'assets/places-interactions.js', [], '1.4.0', true);
}
add_action('wp_enqueue_scripts', 'hmt_places_data_bridge_interactions', 38);
