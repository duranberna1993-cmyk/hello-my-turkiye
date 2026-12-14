<?php
/**
 * Central page → (province, topic) resolution for the 23 approved page types.
 *
 * The Registry maps province roots only. Topic pages are real WordPress
 * subpages whose slugs differ per language and per legacy renderer, so the
 * Design Center matches the existing slug against the approved topic labels.
 * No city-specific code and no new page is created here.
 */
if (!defined('ABSPATH')) { exit; }

/**
 * Slug aliases per topic: the topic key, its Registry TR/EN labels and only
 * legacy suffixes that were observed on real published pages.
 */
function hmt_dc_topic_slug_aliases() {
    static $aliases = null;
    if (is_array($aliases)) { return $aliases; }
    $topics = function_exists('hmt_dc_design_topics') ? hmt_dc_design_topics() : array();
    $legacy = array(
        'municipality' => array('belediye'),
        'opticians' => array('optik'),
    );
    $aliases = array();
    foreach ($topics as $topic => $label) {
        if ($topic === 'home') { continue; }
        $set = array($topic, (string) $label);
        if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'topic')) {
            $cfg = HMT_Registry::topic($topic);
            if (is_array($cfg)) {
                foreach (array('tr', 'en') as $lang) {
                    if (!empty($cfg[$lang]) && is_string($cfg[$lang])) { $set[] = $cfg[$lang]; }
                }
            }
        }
        foreach ((array) ($legacy[$topic] ?? array()) as $suffix) { $set[] = $suffix; }
        $clean = array();
        foreach ($set as $value) {
            $slug = sanitize_title($value);
            if ($slug !== '') { $clean[$slug] = true; }
        }
        $aliases[$topic] = array_keys($clean);
    }
    return $aliases;
}

/** Whole hyphen-delimited token comparison; never a substring guess. */
function hmt_dc_slug_matches_alias($slug, $alias) {
    $slug = sanitize_title((string) $slug);
    $alias = sanitize_title((string) $alias);
    if ($slug === '' || $alias === '') { return false; }
    if ($slug === $alias) { return true; }
    $tokens = explode('-', $slug);
    $atoms = explode('-', $alias);
    $count = count($atoms);
    if ($count < 1 || in_array('', $atoms, true)) { return false; }
    for ($i = 0; $i + $count <= count($tokens); $i++) {
        if (array_slice($tokens, $i, $count) === $atoms) { return true; }
    }
    return false;
}

/** Longest alias wins; an equal-length match between two topics resolves to nothing. */
function hmt_dc_topic_from_slug($slug) {
    $best = '';
    $best_len = 0;
    $tie = false;
    foreach (hmt_dc_topic_slug_aliases() as $topic => $aliases) {
        foreach ($aliases as $alias) {
            if (!hmt_dc_slug_matches_alias($slug, $alias)) { continue; }
            $len = strlen($alias);
            if ($len > $best_len) {
                $best = $topic;
                $best_len = $len;
                $tie = false;
            } elseif ($len === $best_len && $topic !== $best) {
                $tie = true;
            }
        }
    }
    return $tie ? '' : $best;
}

/** Province slug for a root page or any descendant page, via the Registry index. */
function hmt_dc_province_for_page_id($id) {
    $id = (int) $id;
    if ($id < 1 || !class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'province_for_page')) {
        return '';
    }
    $owner = HMT_Registry::province_for_page($id);
    if (is_array($owner) && !empty($owner[0])) { return (string) $owner[0]; }
    if (function_exists('get_post_ancestors')) {
        foreach ((array) get_post_ancestors($id) as $ancestor) {
            $owner = HMT_Registry::province_for_page((int) $ancestor);
            if (is_array($owner) && !empty($owner[0])) { return (string) $owner[0]; }
        }
    }
    // Ownership for an enabled physical EN page comes from the verified TR parent.
    // The renderer separately enforces the exact reciprocal pair and source IDs.
    if (function_exists('hmt_dc_renderer_mode') && function_exists('pll_get_post')
        && function_exists('pll_get_post_language') && pll_get_post_language($id,'slug')==='en'
        && hmt_dc_topic_from_slug(get_post_field('post_name',$id))==='shopping') {
        $parent=(int)get_post_field('post_parent',$id);
        $tr=$parent ? (int)pll_get_post($parent,'tr') : 0;
        $city=$tr ? (HMT_Registry::province_for_page($tr)[0]??'') : '';
        if ($city && $tr===HMT_Registry::verified_page_id($city,'tr')
            && hmt_dc_renderer_mode($city,'shopping')==='shared'
            && $id===hmt_dc_renderer_target('shopping',$city,'en')) return $city;
    }
    // Only the exact signed shopping target can inherit ownership outside the root.
    if (($_GET['hmt_konu']??'')==='shopping' && function_exists('hmt_dc_renderer_preview_args')) {
        $args=hmt_dc_renderer_preview_args();
        if ($args && $args['topic']==='shopping' && $args['lang']==='en'
            && $id===hmt_dc_renderer_target('shopping',$args['city'],'en')) return $args['city'];
    }
    return '';
}

/** True when the province renders its topics through the integrated root (`?hmt_konu`). */
function hmt_dc_city_uses_integrated_topic($city) {
    $city = sanitize_title((string) $city);
    if ($city === 'zonguldak') { return true; }
    if ($city === '' || !class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'province')) { return false; }
    $province = HMT_Registry::province($city);
    return is_array($province) && !empty($province['shared_guide']);
}

/**
 * Real topic page for a province when topics are separate pages.
 * The verified province root is the first source; a reciprocal Polylang
 * translation of that root's topic is accepted when an English page lives
 * under a historical parent. Ambiguity is always reported, never guessed.
 */
function hmt_dc_topic_page_id($city, $topic, $lang = 'tr', &$ambiguous=null) {
    static $cache = array();
    $city = sanitize_title((string) $city);
    $topic = sanitize_key((string) $topic);
    $lang = $lang === 'en' ? 'en' : 'tr';
    $key = $city . '|' . $lang;
    if (!isset($cache[$key])) {
        $cache[$key] = array();
        $root = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'verified_page_id')
            ? (int) HMT_Registry::verified_page_id($city, $lang) : 0;
        if ($root > 0 && function_exists('get_pages')) {
            $pages = get_pages(array(
                'child_of' => $root,
                'lang' => $lang,
                'post_status' => 'publish',
                'sort_column' => 'ID',
                'sort_order' => 'ASC',
            ));
            foreach ((array) $pages as $page) {
                $id = isset($page->ID) ? (int) $page->ID : 0;
                $slug = isset($page->post_name) ? (string) $page->post_name : '';
                if ($id < 1 || $slug === '') { continue; }
                if (function_exists('pll_get_post_language') && pll_get_post_language($id, 'slug') !== $lang) { continue; }
                $resolved = hmt_dc_topic_from_slug($slug);
                if ($resolved !== '' && empty($page->post_password)) {
                    // Never select the first of several competing descendants.
                    $cache[$key][$resolved] = isset($cache[$key][$resolved]) ? 0 : $id;
                }
            }
        }
        // EN pages are often kept under an older EN parent. They are trusted
        // only through the exact, reciprocal translation of this province's
        // verified TR topic, never by a numbered slug or a title guess.
        if ($lang === 'en' && $city !== 'zonguldak' && function_exists('pll_get_post') && function_exists('pll_get_post_language')) {
            foreach (array_keys(hmt_dc_topic_slug_aliases()) as $resolved) {
                if (isset($cache[$key][$resolved])) continue;
                $tr_id = hmt_dc_topic_page_id($city, $resolved, 'tr');
                if ($tr_id < 1) continue;
                $en_id = (int) pll_get_post($tr_id, 'en');
                $en_post = $en_id ? get_post($en_id) : null;
                if (!$en_post || $en_post->post_type !== 'page' || $en_post->post_status !== 'publish'
                    || $en_post->post_password !== '' || pll_get_post_language($en_id, 'slug') !== 'en'
                    || (int) pll_get_post($en_id, 'tr') !== $tr_id) continue;
                $cache[$key][$resolved] = $en_id;
            }
        }
    }
    $ambiguous=isset($cache[$key][$topic]) && $cache[$key][$topic]===0;
    return (int) ($cache[$key][$topic] ?? 0);
}

/**
 * TR/EN topic page pair. An English page is trusted only when Polylang
 * confirms the pair in both directions; otherwise it is reported as absent.
 */
function hmt_dc_topic_page_pair($city, $topic) {
    $tr = hmt_dc_topic_page_id($city, $topic, 'tr');
    $en = hmt_dc_topic_page_id($city, $topic, 'en');
    if ($en && (!$tr || !function_exists('pll_get_post'))) $en=0;
    if ($tr > 0 && $en > 0 && function_exists('pll_get_post')) {
        if ((int) pll_get_post($tr, 'en') !== $en || (int) pll_get_post($en, 'tr') !== $tr) {
            $en = 0;
        }
    }
    return array('tr' => $tr, 'en' => $en);
}

/**
 * Target page for a design preview. Never falls back to a wrong page:
 * integrated cities and home use the verified root; separate topics use
 * the verified TR/EN pair.
 */
function hmt_dc_preview_page_id($topic, $city, $lang = 'tr') {
    $lang = $lang === 'en' ? 'en' : 'tr';
    if ($topic === 'home' || hmt_dc_city_uses_integrated_topic($city)) {
        return class_exists('HMT_Registry') && method_exists('HMT_Registry', 'verified_page_id')
            ? (int) HMT_Registry::verified_page_id($city, $lang) : 0;
    }
    $pair = hmt_dc_topic_page_pair($city, $topic);
    return (int) ($pair[$lang] ?? 0);
}

/** Exact reason why a preview link is unavailable; empty when the link is valid. */
function hmt_dc_renderer_preview_reason($topic, $city, $lang = 'tr') {
    $lang = $lang === 'en' ? 'en' : 'tr';
    $topic = sanitize_key((string) $topic);
    $city = sanitize_title((string) $city);
    if ($topic === '' || $city === '') { return 'İl veya sayfa türü seçilmedi.'; }
    if (!class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'verified_page_id')) { return 'Registry yüklü değil.'; }
    $root = (int) HMT_Registry::verified_page_id($city, $lang);
    if ($root < 1) { return 'İl kökü doğrulanamadı (yayında değil, yanlış üst sayfa veya Polylang dili uyuşmuyor).'; }
    if ($topic === 'home' || (function_exists('hmt_dc_city_uses_integrated_topic') && hmt_dc_city_uses_integrated_topic($city))) { return ''; }
    if (hmt_dc_topic_page_id($city, $topic, $lang) < 1) { return 'Bu il/konu/dil için yayınlanmış gerçek konu sayfası bulunamadı.'; }
    $pair = hmt_dc_topic_page_pair($city, $topic);
    if ((int) ($pair[$lang] ?? 0) < 1) { return 'TR/EN Polylang eşleşmesi doğrulanmadı.'; }
    return '';
}
