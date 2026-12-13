<?php

final class HMT_Zonguldak_Home {
    public static function decorate(string $html, callable $card_url): string {
        // This adapter targets the observed bridge output. Fail closed if it changes.
        $section = '~<section\b(?=[^>]*\bid="hmtip-topics")(?=[^>]*\bclass="hmt-z-topicnav")[^>]*>.*?</section>~s';
        if (preg_match_all($section, $html, $sections) !== 1) {
            return $html;
        }
        $seen = array();
        $valid = true;
        $old = $sections[0][0];
        $new = preg_replace_callback(
            '~<a\b(?=[^>]*\bid="hmtip-topic-([a-z_]+)")(?=[^>]*\bclass="hmt-z-topicnav__card\b)[^>]*>.*?</a>~s',
            static function ($match) use (&$seen, &$valid, $card_url) {
                $topic = $match[1];
                $card = $match[0];
                preg_match('~\bhref="([^"]+)"~', $card, $href);
                if (!HMT_Registry::topic($topic) || isset($seen[$topic])
                    || !self::matches_topic($href[1] ?? '', $topic)) {
                    $valid = false;
                    return $card;
                }
                $url = esc_url($card_url($topic));
                if (!$url) {
                    $valid = false;
                    return $card;
                }
                $seen[$topic] = true;
                $card = preg_replace_callback('~<img\b[^>]*>~i', static function () use ($url) {
                    return '<img src="' . $url . '" alt="" width="160" height="160" loading="lazy" decoding="async">';
                }, $card, -1, $images);
                $valid = $valid && $images === 1;
                return $card;
            },
            $old
        );
        if (!$valid || $new === null || count($seen) !== count(HMT_Registry::catalog()['topics'] ?? array())) {
            return $html;
        }
        $new = str_replace('class="hmt-z-topicnav"', 'class="hmt-z-topicnav hmt-registry-home"', $new);
        return str_replace($old, $new, $html);
    }

    private static function matches_topic(string $href, string $topic): bool {
        $query = parse_url(html_entity_decode($href, ENT_QUOTES, 'UTF-8'), PHP_URL_QUERY);
        parse_str(is_string($query) ? $query : '', $params);
        return ($params['hmt_konu'] ?? null) === $topic;
    }
}
