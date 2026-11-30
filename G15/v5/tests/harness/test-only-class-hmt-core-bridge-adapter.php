<?php
/**
 * TEST-ONLY stub. This file stands in for the MISSING source dependency:
 *   kaynak/hmt-central-core/core/class-hmt-core-bridge-adapter.php
 *   (plugins/hmt-central-core/core/class-hmt-core-bridge-adapter.php on staging)
 * It is NOT shipped in the candidate and does NOT replace any real source.
 * It exists solely to drive offline rendering tests of the filter contract
 * `apply_filters('hmt_bridge_content', null, $city, $topic, $lang)`.
 * On staging the real adapter (not present in kaynak/) must be used.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('HMT_Core_Bridge_Adapter')) {
    class HMT_Core_Bridge_Adapter {
        public function provinces() { return HMT_Central_Core::provinces(); }
        public function province($slug) { return HMT_Central_Core::province($slug); }
        public function topics() { return HMT_Central_Core::topics(); }
        public function content($city, $topic, $lang) {
            return apply_filters('hmt_bridge_content', null, sanitize_title((string) $city), sanitize_key((string) $topic), $lang === 'en' ? 'en' : 'tr');
        }
        public function affiliate_offers($city, $topic, $lang) { return array(); }
    }
}
