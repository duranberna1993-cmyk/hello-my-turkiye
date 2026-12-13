<?php
if (!defined('ABSPATH')) { exit; }

/** Bridge-shaped adapter keeps the 4.6 pilot usable if the separate Bridge is absent. */
final class HMT_Core_Bridge_Adapter {
    public function provinces() { return HMT_Central_Core::provinces(); }
    public function province($slug) { return HMT_Central_Core::province($slug); }
    public function topics() { return HMT_Central_Core::topics(); }
    public function content($city, $topic, $lang) {
        $context = HMT_Central_Core::normalize_context($city, $topic, $lang, '');
        if (is_wp_error($context)) { return null; }
        return apply_filters('hmt_bridge_content', null, $context['city'], $context['topic'], $context['lang']);
    }
    public function affiliate_offers($city, $topic, $lang) {
        $context = HMT_Central_Core::normalize_context($city, $topic, $lang, '');
        if (is_wp_error($context)) { return array(); }
        $offers = apply_filters('hmt_bridge_affiliate_offers', array(), $context['city'], $context['topic'], $context['lang']);
        return is_array($offers) ? $offers : array();
    }
}
