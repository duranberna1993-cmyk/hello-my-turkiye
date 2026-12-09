<?php
/** Scoped HMT styled combined directory for the Zonguldak business directory (TR/EN). */
if(!defined('ABSPATH')){exit;}
$css_file=plugin_dir_path(__DIR__).'assets/all-businesses-zonguldak.css';
$js_file=plugin_dir_path(__DIR__).'assets/all-businesses-zonguldak.js';
?>
<style id="hmt-all-businesses-zonguldak-css"><?php if(is_readable($css_file)){echo file_get_contents($css_file);} ?></style>
<div id="hmt-zonguldak-isletmeler" class="hmt-all-businesses hmtfood" lang="<?php echo esc_attr($i18n['lang']); ?>">
 <div class="hmt-all-breadcrumb"><a href="<?php echo esc_url($i18n['breadcrumb_url']); ?>"><?php echo esc_html($i18n['breadcrumb_city']); ?></a> <span>›</span><span><?php echo esc_html($i18n['breadcrumb_current']); ?></span></div>
 <header class="hmt-all-hero"><span class="hmt-all-kicker"><?php echo esc_html($i18n['kicker']); ?></span><h1><?php echo esc_html($i18n['h1']); ?></h1><p><?php echo esc_html($i18n['intro']); ?></p><div class="hmt-all-count"><?php echo count($items); ?><?php echo esc_html($i18n['count_suffix']); ?></div></header>
 <section class="hmt-all-filter" aria-label="<?php echo esc_attr($i18n['filter_aria']); ?>"><div class="hmt-all-filtergrid"><label><?php echo esc_html($i18n['search_label']); ?><input id="hmt-all-search" type="search" placeholder="<?php echo esc_attr($i18n['search_placeholder']); ?>" autocomplete="off"></label><label><?php echo esc_html($i18n['category_label']); ?><select id="hmt-all-category"><option value=""><?php echo esc_html($i18n['category_all']); ?></option><?php foreach($categories as $slug=>$name): ?><option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($name); ?></option><?php endforeach; ?></select></label><label><?php echo esc_html($i18n['district_label']); ?><select id="hmt-all-district"><option value=""><?php echo esc_html($i18n['district_all']); ?></option><?php foreach(array_keys($districts) as $district): ?><option value="<?php echo esc_attr($district); ?>"><?php echo esc_html($district); ?></option><?php endforeach; ?></select></label><button id="hmt-all-reset" type="button"><?php echo esc_html($i18n['reset']); ?></button></div></section>
 <div class="hmt-all-sectiontitle"><h2><?php echo esc_html($i18n['section_title']); ?></h2><span id="hmt-all-visible" aria-live="polite"><?php echo count($items); ?><?php echo esc_html($i18n['visible_suffix']); ?></span></div>
 <div class="hmt-all-grid" id="hmt-all-grid">
  <?php foreach($items as $item): ?>
    <div class="hmt-all-item" data-name="<?php echo esc_attr($item['title'].' '.$item['category'].' '.$item['district']); ?>" data-topic="<?php echo esc_attr($item['topic']); ?>" data-district="<?php echo esc_attr($item['district']); ?>"><?php echo $item['card']; ?></div>
  <?php endforeach; ?>
 </div>
 <p class="hmt-all-empty" id="hmt-all-empty" hidden><?php echo esc_html($i18n['empty']); ?></p>
 <p class="hmt-all-notice"><?php echo esc_html($i18n['notice']); ?></p>
</div>
<script id="hmt-all-businesses-zonguldak-js"><?php if(is_readable($js_file)){echo file_get_contents($js_file);} ?></script>
