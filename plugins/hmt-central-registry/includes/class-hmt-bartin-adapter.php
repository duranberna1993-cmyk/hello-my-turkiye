<?php

final class HMT_Registry_Bartin_Adapter {
    public static function sections(string $topic, string $lang, array $records): array {
        return HMT_Registry_Topic_Chapters::prepare('bartin', $topic, $lang, $records)['sections'];
    }

    public static function renderer_available(): bool {
        return defined('HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW') && HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW === true
            && class_exists('HMT_Bartin_21_Pilot')
            && defined('HMT_Bartin_21_Pilot::VERSION') && HMT_Bartin_21_Pilot::VERSION === '0.3.11'
            && is_callable(array('HMT_Bartin_21_Pilot', 'registry_chapters_v1'));
    }

    public static function chapters(string $topic, string $lang, array $records): string {
        if (!self::renderer_available() || $topic === 'holiday_planner') {
            return '';
        }
        $data = HMT_Registry_Topic_Chapters::prepare('bartin', $topic, $lang, $records);
        if (!$data['sections']) {
            return '';
        }
        return HMT_Bartin_21_Pilot::registry_chapters_v1(
            $topic, $lang, HMT_Registry::topic($topic)[$lang], $data['sections'], $data['districts']
        );
    }
}
