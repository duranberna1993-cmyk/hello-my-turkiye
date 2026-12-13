<?php
/**
 * HMT 81 shared layout contract v1 — Bartın-scoped acceptance adapter.
 * One menu, one immersive hero wrapper, one footer for the 21 topic views.
 * Province-specific text/data remain outside this module. This module does not
 * edit Zonguldak, themes, global navigation, bookings, or Directorist records.
 * After visual acceptance, the same contract can be moved to HMT Design Center.
 */
if (!defined('ABSPATH')) exit;
final class HMTBP81_Layout {
    public static function rules() {
        $source = function_exists('hmt_dc_settings') ? (array)hmt_dc_settings() : array();
        $pick = static function($name,$fallback) use($source) {
            return sanitize_hex_color($source[$name]??'') ?: $fallback;
        };
        return array(
            'accent'=>$pick('accent','#a3263a'),
            'deep'=>'#24212b',
            'paper'=>$pick('paper','#f7f3eb'),
            'ink'=>$pick('ink','#28252a'),
            'columns'=>4,
            'modules'=>array('header','immersive_hero','topic_rail','topic_sections','districts','top_banner','bottom_banner','directorist_cards','topic_links','footer'),
            'data_mode'=>'example-only',
        );
    }
    private static function config($province='bartin') {
        // Reusable province contract; exactly one instance is enabled in this pilot.
        $cfg=array('province'=>'bartin','province_label'=>'Bartın','province_root'=>home_url('/sehirler/bartin/'),
            'english_root'=>home_url('/en/cities/bartin/'),'cities'=>home_url('/sehirler/'),
            'home'=>home_url('/'),'languages'=>array('Türkçe','English'));
        return apply_filters('hmtbp81_layout_config',$cfg,$province);
    }
    public static function navigation($province, $topic, $tr_url) {
        $cfg=self::config($province);
        $guide=$topic?'#hmtbp2-intro':'#hmtbp2-topics';
        $html='<nav class="hmtbp81__top" aria-label="Hello My Türkiye üst gezintisi" data-hmt-component="shared-header">';
        $html.='<a class="hmtbp81__logo" href="'.esc_url($cfg['home']).'" aria-label="Hello My Türkiye ana sayfa"><span>HELLO MY</span><strong>TÜRKİYE</strong></a>';
        $html.='<div class="hmtbp81__toplinks">'
            .'<a href="'.esc_url($cfg['cities']).'">Şehirler</a>'
            .'<a href="'.esc_url($cfg['province_root']).'">Şehir rehberine dön</a>'
            .'<a href="'.esc_url($guide).'">Rehberi oku ↓</a></div>';
        $html.='<div class="hmtbp81__langs" aria-label="Dil bağlantıları">'
            .'<a class="is-current" href="'.esc_url($tr_url).'" lang="tr" aria-current="page">Türkçe</a>'
            .'<a href="'.esc_url($cfg['english_root']).'" lang="en" title="English city page — the pilot topic has not been translated">English</a></div>';
        return $html.'</nav>';
    }
    public static function footer($province, $topic, $tr_url) {
        $cfg=self::config($province);
        $links=array(
            array('Gizlilik Politikası',home_url('/gizlilik-politikasi/')),
            array('Çerez Politikası',home_url('/cerez-politikasi-ab/')),
            array('Kullanım Koşulları',home_url('/kullanim-kosullari/')),
        );
        $quick=array(
            array('Keşfet',$cfg['home']),
            array('Şehirler',$cfg['cities']),
            array('Hakkımızda',home_url('/hakkimizda/')),
            array('İletişim',home_url('/iletisim/')),
        );
        $html='<footer class="hmtbp81__footer" id="hmtbp81-footer" data-hmt-component="shared-footer" aria-label="Hello My Türkiye alt bilgi"><div class="hmtbp81__footer-grid">';
        $html.='<div class="hmtbp81__footer-about"><a class="hmtbp81__footer-brand" href="'.esc_url($cfg['home']).'"><span>HELLO MY</span><strong>TÜRKİYE</strong></a>';
        $html.='<p>İnsanları Türkiye genelindeki doğrulanmış işletmelerle buluşturan ulusal bir platform.</p>';
        $html.='<div class="hmtbp81__footer-langs" aria-label="Dil bağlantıları"><a href="'.esc_url($tr_url).'" lang="tr">Türkçe</a><a href="'.esc_url($cfg['english_root']).'" lang="en">English</a></div></div>';
        $html.='<div class="hmtbp81__footer-col"><h2>Yasal Bilgiler</h2><ul>';
        foreach($links as $item)$html.='<li><a href="'.esc_url($item[1]).'">'.esc_html($item[0]).'</a></li>';
        $html.='</ul></div>';
        $html.='<div class="hmtbp81__footer-col"><h2>Hızlı Erişim</h2><ul>';
        foreach($quick as $item)$html.='<li><a href="'.esc_url($item[1]).'">'.esc_html($item[0]).'</a></li>';
        $html.='</ul><form class="hmtbp81__search" role="search" method="get" action="'.esc_url($cfg['home']).'">'
            .'<label for="hmtbp81-search">Türkiye’de ara</label><div><input id="hmtbp81-search" name="s" type="search" placeholder="Şehir, işletme veya konu…" required><button type="submit">Ara</button></div></form></div>';
        $html.='<div class="hmtbp81__footer-col hmtbp81__footer-business"><h2>İşletmeler İçin</h2><p>İşletmenizi Hello My Türkiye’ye ekleyin ve Türkiye’yi keşfeden ziyaretçilere ulaşın.</p>'
            .'<a class="hmtbp81__footer-primary" href="'.esc_url(home_url('/listeleme-ekle/')).'">İşletmeni Ücretsiz Ekle</a>'
            .'<a class="hmtbp81__footer-login" href="'.esc_url(home_url('/sign-in-2/')).'">İşletme Girişi</a></div>';
        $html.='</div><div class="hmtbp81__footer-bottom">81 İL. SINIRSIZ KEŞİF.</div></footer>';
        return $html;
    }
}
