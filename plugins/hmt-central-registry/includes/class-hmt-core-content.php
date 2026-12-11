<?php

final class HMT_Registry_Core_Content {
    public static function register(): void {
        if (defined('HMT_REGISTRY_CORE_CONTENT_PILOT') && HMT_REGISTRY_CORE_CONTENT_PILOT === true) {
            add_filter('hmt_bridge_content', array(__CLASS__, 'provide'), 90, 4);
        }
    }

    /** Publish stored content only for a verified shared city pair. */
    public static function provide($current, $province, $topic, $lang) {
        if ($current !== null || !is_string($province) || !is_string($topic)
            || $topic === 'holiday_planner' || !HMT_Registry::topic($topic)
            || !in_array($lang, array('tr', 'en'), true)) {
            return $current;
        }
        $profile = HMT_Registry::province($province);
        if (($profile['shared_guide'] ?? false) !== true || !HMT_Registry::translation_id($province, $lang)) {
            return $current;
        }
        $records = HMT_Registry_Topic_View::stored_records($province, $topic, $lang);
        if (!$records) {
            return $current;
        }
        $lead = reset($records);
        $sections = array();
        $sources = array($lead['source']);
        foreach (array_slice($records, 1) as $record) {
            $sections[] = array(
                'heading' => $record['title'],
                'paragraphs' => array($record['description']),
            );
            $sources[] = $record['source'];
        }
        return array(
            'city' => $province,
            'topic' => $topic,
            'lang' => $lang,
            'editorial_status' => 'verified',
            'summary' => $lead['title'],
            'content' => $lead['description'],
            'sections' => $sections,
            'sources' => array_values(array_unique($sources)),
        );
    }
}
