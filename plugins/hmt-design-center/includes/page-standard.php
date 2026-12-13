<?php
/**
 * Contract-driven page standard shared by the 23 approved page types.
 *
 * The design standard is read from the Registry contract. Province content
 * stays separate: this file never decides which province's content to show.
 */
if (!defined('ABSPATH')) { exit; }

/** Contract for one topic through the existing Registry loader. */
function hmt_dc_page_contract($topic) {
    $topic = sanitize_key((string) $topic);
    if ($topic === '' || !class_exists('HMT_Page_Contract') || !method_exists('HMT_Page_Contract', 'get')) {
        return null;
    }
    $contract = HMT_Page_Contract::get($topic);
    return is_array($contract) ? $contract : null;
}

/** Ordered section roles; titles, bounds and cards come from contract data. */
function hmt_dc_standard_sections($topic) {
    $contract = hmt_dc_page_contract($topic);
    if (!$contract) { return array(); }
    $sections = array();
    foreach ((array) ($contract['sections'] ?? array()) as $order => $section) {
        if (!is_array($section)) { continue; }
        $id = sanitize_key((string) ($section['id'] ?? ''));
        if ($id === '') { continue; }
        $min = max(0, (int) ($section['image_min'] ?? 0));
        $max = array_key_exists('image_max', $section) && $section['image_max'] !== null
            ? max($min, (int) $section['image_max']) : $min;
        $sections[$id] = array(
            'id' => $id, 'order' => (int) $order,
            'tr' => (string) ($section['tr'] ?? ''), 'en' => (string) ($section['en'] ?? ''),
            'state' => (string) ($section['state'] ?? 'required'),
            'image_min' => $min, 'image_max' => $max,
            'card_count' => (int) ($section['card_count'] ?? 0),
            'contract' => $section,
        );
    }
    return $sections;
}

/**
 * Variable content-chapter bounds. A contract may set content.min/max;
 * otherwise a technical sanity range applies, not a fixed section standard.
 */
function hmt_dc_standard_chapter_bounds($topic) {
    $contract = hmt_dc_page_contract($topic);
    $content = is_array($contract['content'] ?? null) ? $contract['content'] : array();
    $min = max(1, (int) ($content['min'] ?? 1));
    // No arbitrary upper limit: only an explicit contract bound can cap content.
    $max = array_key_exists('max', $content) ? max($min, (int) $content['max']) : PHP_INT_MAX;
    return array('min' => $min, 'max' => $max);
}

/** Errors for a province's chapter list. Titles and bodies are data, not fixed ids. */
function hmt_dc_standard_chapter_errors($topic, $chapters) {
    $errors = array();
    $seen = array();
    $chapters = is_array($chapters) ? array_values($chapters) : array();
    $bounds = hmt_dc_standard_chapter_bounds($topic);
    if (count($chapters) < $bounds['min']) { $errors[] = 'en az ' . $bounds['min'] . ' içerik bölümü gerekli'; }
    if (count($chapters) > $bounds['max']) { $errors[] = 'en fazla ' . $bounds['max'] . ' içerik bölümü'; }
    foreach ($chapters as $chapter) {
        if (!is_array($chapter)) { $errors[] = 'geçersiz bölüm'; continue; }
        $id = sanitize_key((string) ($chapter['id'] ?? ''));
        $title = trim((string) ($chapter['title'] ?? ''));
        if ($id === '') { $errors[] = 'kimliksiz bölüm'; continue; }
        if (isset($seen[$id])) { $errors[] = 'tekrar eden bölüm: ' . $id; }
        $seen[$id] = true;
        if ($title === '') { $errors[] = 'başlıksız bölüm: ' . $id; }
        if (empty($chapter['paragraphs']) && empty($chapter['items'])) { $errors[] = 'içeriksiz bölüm: ' . $id; }
    }
    return $errors;
}

/** Per-section image slot, stored in the existing central topic media option. */
function hmt_dc_section_image_id($city, $topic, $section) {
    $city = sanitize_title((string) $city);
    $topic = sanitize_key((string) $topic);
    $section = sanitize_key((string) $section);
    if ($city === '' || $topic === '' || $section === '') { return 0; }
    $images = function_exists('hmt_dc_saved_topic_images') ? hmt_dc_saved_topic_images($city) : array();
    return (int) ($images['sections'][$topic][$section] ?? 0);
}

/** A slot always exists for a standard section; the image may still be pending. */
function hmt_dc_section_slot($city, $topic, $section) {
    $id = hmt_dc_section_image_id($city, $topic, $section);
    return array('id' => $id, 'status' => $id > 0 ? 'selected' : 'pending');
}

/** Design state only: global standard, province overlay, signed preview or default. */
function hmt_dc_design_state($topic, $city) {
    if (!function_exists('hmt_dc_effective_design')) { return 'unknown'; }
    $design = hmt_dc_effective_design($topic, $city);
    if (!empty($design['preview'])) { return 'preview'; }
    if (!empty($design['province'])) { return 'province'; }
    if (!empty($design['global'])) { return 'global'; }
    return 'default';
}

/** Content state is separate from the design standard; renderers may report it. */
function hmt_dc_content_state($topic, $city, $lang = 'tr') {
    return (string) apply_filters('hmt_dc_content_state', 'unknown', sanitize_key((string) $topic),
        sanitize_title((string) $city), $lang === 'en' ? 'en' : 'tr');
}

function hmt_dc_standard_status($topic, $city, $lang = 'tr') {
    return array(
        'design' => hmt_dc_design_state($topic, $city),
        'content' => hmt_dc_content_state($topic, $city, $lang),
        'sections' => count(hmt_dc_standard_sections($topic)),
    );
}

/**
 * Whether a renderer may be activated. Design activation is independent of
 * content; a renderer that needs its source data can narrow this by filter.
 */
function hmt_dc_standard_can_activate($topic, $city) {
    // Opt-in: a page type must register its readiness before it can be activated.
    return (bool) apply_filters('hmt_dc_standard_can_activate', false,
        sanitize_key((string) $topic), sanitize_title((string) $city));
}
