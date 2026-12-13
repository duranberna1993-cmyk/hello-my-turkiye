<?php
/** Server-side adapter for the existing Core health guide shell. */
final class HMT_Zonguldak_Health_First_Render {
    public static function apply(string $html): string {
        if (!class_exists('WP_HTML_Tag_Processor') || strpos($html, 'data-hmt-health-ssr') !== false
            || stripos($html, '</body>') === false) {
            return $html;
        }
        $base = esc_url(rtrim(home_url('/'), '/') . '/');
        $source = file_get_contents(__DIR__ . '/health-sections.json');
        $views = is_string($source) ? json_decode(str_replace('{{site}}', $base, $source), true) : null;
        if (!is_array($views)) {
            return $html;
        }

        $hero = self::span($html, 'header', 'class', 'hmtip__hero');
        $guide = self::span($html, 'section', 'id', 'hmtip-topic-guide');
        $district = self::span($html, 'section', 'id', 'hmtip-district-guide');
        $navigation = self::span($html, 'section', 'id', 'hmtmotion-more-guides');
        if (!$hero || !$guide || !$district || !$navigation
            || $hero[2] > $guide[0] || $guide[2] > $district[0] || $district[2] > $navigation[0]) {
            return $html;
        }

        $hero_html = substr($html, $hero[0], $hero[2] - $hero[0]);
        $cover = self::span($hero_html, 'div', 'class', 'hmtmotion__covertext');
        if (!$cover) {
            return $html;
        }
        $hero_html = self::replace_inner($hero_html, $cover, $views['hero']);
        $tags = new WP_HTML_Tag_Processor($hero_html);
        $tags->next_tag('HEADER');
        $tags->add_class('hmt-health-hero');
        if (!$tags->next_tag('IMG')) {
            return $html;
        }
        foreach (array('srcset','sizes','data-src','data-srcset','data-sizes','data-lazy-src','data-lazy-srcset') as $attribute) {
            $tags->remove_attribute($attribute);
        }
        $tags->set_attribute('src', content_url('uploads/2026/11/hmt-zonguldak-medikal-hero.jpg'));
        $tags->set_attribute('alt', 'Hastane ortamında kullanılan tıbbi cihazlar ve sağlık ekipmanları');
        $tags->set_attribute('loading', 'eager');
        $tags->set_attribute('fetchpriority', 'high');
        $hero_html = $tags->get_updated_html();

        $district_html = self::districts(substr($html, $district[0], $district[2] - $district[0]), $views['districts']);
        if ($district_html === null) {
            return $html;
        }
        // Make independent edits from the end so their offsets stay stable.
        $html = substr_replace($html, $views['bottom'], $navigation[2], 0);
        $html = substr_replace($html, $district_html . $views['related'] . $views['faq'] . $views['register'],
            $district[0], $district[2] - $district[0]);
        $html = self::replace_inner($html, $guide, $views['guide']);
        $html = substr_replace($html, $hero_html, $hero[0], $hero[2] - $hero[0]);

        $tags = new WP_HTML_Tag_Processor($html);
        if (!$tags->next_tag('BODY')) {
            return $html;
        }
        $tags->add_class('hmt-health-premium');
        $tags->set_attribute('data-hmt-health-ssr', '1');
        $html = $tags->get_updated_html();
        // The old renderer is needed only if the expected Core shell was absent.
        return preg_replace('~<script\b[^>]*\bid=["\x27]hmt-health-zonguldak-js["\x27][^>]*>\s*</script\s*>~i', '', $html, 1);
    }

    private static function districts(string $html, array $cards): ?string {
        $title = self::span($html, 'h2', 'id', 'hmt-district-title');
        if (!$title) {
            return null;
        }
        $html = self::replace_inner($html, $title, 'Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri');
        $html = preg_replace('~(</h2>\s*<p\b[^>]*>).*?(</p>)~is',
            '$1Her ilçede hastane, aile sağlığı ve muayene seçenekleri farklıdır. İlçe kartlarını açarak başvuru yolunu, resmi sağlık birimlerini ve merkeze ulaşım bağlantısını inceleyin.$2',
            $html, 1);
        $seen = array();
        $html = preg_replace_callback('~<details\b[^>]*>.*?</details>~is', static function ($match) use ($cards, &$seen) {
            $card = $match[0];
            if (!preg_match('~<summary\b[^>]*>(.*?)</summary>~is', $card, $summary, PREG_OFFSET_CAPTURE)
                || !preg_match('~<h3\b[^>]*>(.*?)</h3>~is', $summary[1][0], $heading)) {
                return $card;
            }
            $name = trim(html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $body = self::span($card, 'div', 'class', 'hmtmotion__district-body');
            if (!$body || !isset($cards[$name]) || isset($seen[$name])) {
                return $card;
            }

            $card = self::replace_inner($card, $body, $cards[$name]['body']);
            $text = preg_replace('~<p\b[^>]*>.*?</p>~is', '<p>' . $cards[$name]['summary'] . '</p>', $summary[1][0], 1, $changed);
            if (!$changed) {
                $text .= '<p>' . $cards[$name]['summary'] . '</p>';
            }
            $card = substr_replace($card, '<span class="hmt-health-district__emblem" aria-hidden="true"></span>' . $text,
                $summary[1][1], strlen($summary[1][0]));
            $tags = new WP_HTML_Tag_Processor($card);
            if (!$tags->next_tag(array('tag_name'=>'DETAILS','class_name'=>'hmtmotion__district-card'))) {
                return $match[0];
            }
            $tags->add_class('hmt-health-district');
            $seen[$name] = true;
            return $tags->get_updated_html();
        }, $html);
        if (count($seen) !== count($cards)) {
            return null;
        }

        $tags = new WP_HTML_Tag_Processor($html);
        $tags->next_tag('SECTION');
        $tags->add_class('hmt-health-districts');
        if ($tags->next_tag('H2')) {
            $tags->remove_class('hmt-ds-motif');
            $tags->remove_attribute('style');
            $tags->remove_attribute('data-hmt-ds-motif');
        }
        return $tags->get_updated_html();
    }

    private static function replace_inner(string $html, array $span, string $contents): string {
        return substr_replace($html, $contents, $span[1], $span[3] - $span[1]);
    }

    private static function span(string $html, string $tag, string $attribute, string $value): ?array {
        $token = '~</?' . $tag . '\b(?:[^>"\x27]|"[^"]*"|\x27[^\x27]*\x27)*>~i';
        preg_match_all($token, $html, $matches, PREG_OFFSET_CAPTURE);
        $start = $inner = null;
        $depth = 0;
        foreach ($matches[0] as [$markup, $offset]) {
            if ($start === null) {
                if ($markup[1] === '/') {
                    continue;
                }
                $tags = new WP_HTML_Tag_Processor($markup);
                $tags->next_tag();
                $match = $attribute === 'class' ? $tags->has_class($value) : $tags->get_attribute($attribute) === $value;
                if (!$match) {
                    continue;
                }
                $start = $offset;
                $inner = $offset + strlen($markup);
                $depth = 1;
                continue;
            }
            $depth += $markup[1] === '/' ? -1 : 1;
            if ($depth === 0) {
                return array($start, $inner, $offset + strlen($markup), $offset);
            }
        }
        return null;
    }
}
