<?php

final class HMT_Registry_Bartin_Adapter {
    public static function sections(string $topic, string $lang, array $records): array {
        $sections = array();
        foreach (array_slice(HMT_Registry_Topic_View::verified_records($records, 'bartin', $topic, $lang), 0, 30) as $record) {
            $images = array();
            foreach (array_slice((array) ($record['image_ids'] ?? array()), 0, 3) as $id) {
                if (is_int($id) && $id > 0 && wp_attachment_is_image($id)) {
                    $images[$id] = $id;
                }
            }
            $sections[] = array(
                'title'=>$record['title'], 'text'=>$record['description'],
                'visual_slots'=>count($images), 'image_ids'=>array_values($images),
                'source'=>$record['source'],
            );
        }
        return $sections;
    }

    public static function renderer_available(): bool {
        return defined('HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW') && HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW === true
            && class_exists('HMT_Bartin_21_Pilot')
            && is_callable(array('HMT_Bartin_21_Pilot', 'registry_chapters_v1'));
    }

    public static function chapters(string $topic, string $lang, array $records): string {
        if (!self::renderer_available() || $topic === 'holiday_planner') {
            return '';
        }
        $sections = self::sections($topic, $lang, $records);
        if (!$sections) {
            return '';
        }
        $districts = array();
        foreach (HMT_Registry_Topic_View::verified_records($records, 'bartin', $topic, $lang) as $record) {
            $name = $record['district'] ?? null;
            if (is_string($name) && ($name = trim($name)) !== '' && !isset($districts[$name])) {
                $districts[$name] = array($name, $record['title'], $record['description']);
            }
            if (count($districts) === 12) {
                break;
            }
        }
        return HMT_Bartin_21_Pilot::registry_chapters_v1(
            $topic, $lang, HMT_Registry::topic($topic)[$lang], $sections, array_values($districts)
        );
    }
}
