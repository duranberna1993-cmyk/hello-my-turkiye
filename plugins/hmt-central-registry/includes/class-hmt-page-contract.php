<?php

/**
 * Read-only page-contract loader for the 23 central page types.
 *
 * Contracts live in data/contracts/<topic>.json. This class does not render
 * anything and does not change any existing page output. It is the single
 * machine-readable source for section order, TR/EN titles, photo slots and
 * optional/conditional rules that the Registry panel can later edit.
 */
final class HMT_Page_Contract {
    private const SCHEMA = 'hmt.page-contract.v1';
    private static $cache = array();

    public static function get(string $topic): ?array {
        $topic = sanitize_key($topic);
        if ($topic === '') { return null; }
        if (array_key_exists($topic, self::$cache)) { return self::$cache[$topic]; }
        $path = __DIR__ . '/../data/contracts/' . $topic . '.json';
        if (!is_readable($path)) { return self::$cache[$topic] = null; }
        $raw = file_get_contents($path);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return self::$cache[$topic] = is_array($data) && ($data['schema'] ?? '') === self::SCHEMA ? $data : null;
    }

    public static function sections(string $topic): array {
        $contract = self::get($topic);
        $sections = $contract['sections'] ?? array();
        return is_array($sections) ? $sections : array();
    }

    /** Returns a list of human-readable errors; an empty list means valid. */
    public static function validate(string $topic): array {
        $errors = array();
        $contract = self::get($topic);
        if ($contract === null) { return array($topic . ': sözleşme bulunamadı veya şema geçersiz'); }
        if (($contract['topic'] ?? '') !== sanitize_key($topic)) { $errors[] = 'topic alanı dosya adıyla uyuşmuyor'; }
        if (!is_array($contract['sections'] ?? null) || !$contract['sections']) { return array_merge($errors, array('sections boş')); }
        $ids = array();
        $ratios = array('16:9', '4:3', '3:2', '1:1', '1.91:1', '21:9');
        foreach ($contract['sections'] as $i => $section) {
            if (!is_array($section)) { $errors[] = 'section ' . $i . ' dizi değil'; continue; }
            $id = (string) ($section['id'] ?? '');
            if ($id === '' || !preg_match('/^[a-z0-9][a-z0-9._-]{2,63}$/', $id)) { $errors[] = 'section ' . $i . ' geçersiz id'; continue; }
            if (isset($ids[$id])) { $errors[] = 'tekrarlanan section id: ' . $id; }
            $ids[$id] = true;
            foreach (array('tr', 'en') as $lang) {
                if (trim((string) ($section[$lang] ?? '')) === '') { $errors[] = $id . ': ' . $lang . ' başlığı boş'; }
            }
            $state = (string) ($section['state'] ?? '');
            if (!in_array($state, array('required', 'conditional', 'optional'), true)) { $errors[] = $id . ': state geçersiz'; }
            $ratio = (string) ($section['image_ratio'] ?? '');
            if ($ratio !== '' && !in_array($ratio, $ratios, true)) { $errors[] = $id . ': image_ratio geçersiz'; }
            if (isset($section['image_min'], $section['image_max']) && (int) $section['image_max'] < (int) $section['image_min']) {
                $errors[] = $id . ': image_max < image_min';
            }
        }
        foreach (array('hero', 'footer') as $required) {
            if (!isset($ids[$required])) { $errors[] = 'zorunlu bölüm eksik: ' . $required; }
        }
        return $errors;
    }
}
