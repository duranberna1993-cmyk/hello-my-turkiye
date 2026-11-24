<?php

/**
 * Adapts the integrated directory fragment before the theme prints it.
 * Core remains the source of listings, controls, banners and navigation.
 */
final class HMT_Registry_Health_First_Content {
    public static function register(string $topic, callable $matches, string $source, string $script): void {
        add_filter('the_content', static function ($html) use ($topic, $matches, $source, $script) {
            if (!is_string($html) || !$matches() || is_preview() || is_feed()
                || untrailingslashit(home_url('/')) !== 'https://hellomyturkiye.com/hmt-test'
                || is_embed() || !is_main_query() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) {
                return $html;
            }

            $json = is_readable($source) ? file_get_contents($source) : false;
            if (is_string($json) && $topic === 'health') {
                $json = str_replace('{{site}}', esc_url(trailingslashit(home_url('/'))), $json);
            }
            $layout = is_string($json) ? json_decode($json, true) : null;
            $updated = is_array($layout) ? self::render($html, $topic, $layout) : $html;
            if ($updated !== $html) {
                wp_dequeue_script($script);
            }
            return $updated;
        }, PHP_INT_MAX);
    }

    public static function render(string $html, string $topic, array $layout): string {
        if (!class_exists('DOMDocument') || strpos($html, 'hmtip-topic-guide') === false) {
            return $html;
        }

        $document = self::parse($html);
        if (!$document) {
            return $html;
        }
        $xpath = new DOMXPath($document);
        $fragment = $document->documentElement;
        $shell = self::one($xpath, './*[' . self::has_class('hmtip--topic') . ']', $fragment);
        if (!$shell || $shell->hasAttribute('data-hmt-guide-first')) {
            return $html;
        }
        $guide = self::one($xpath, './*[@id="hmtip-topic-guide"]', $shell);
        $hero = self::one($xpath, './*[' . self::has_class('hmtip__hero') . ']', $shell);
        $more = self::one($xpath, './*[@id="hmtmotion-more-guides"]', $shell);
        if (!$guide || !$hero || !$more) {
            return $html;
        }

        if ($topic === 'health') {
            if (!self::render_overview($xpath, $shell, $hero, $guide, $more, $layout)) {
                return $html;
            }
            return self::serialize($fragment, $shell, $topic);
        }

        if ($topic === 'medical') {
            return self::render_medical($xpath, $shell, $hero, $guide, $more, $layout)
                ? self::serialize($fragment, $shell, $topic) : $html;
        }

        $filter = self::one($xpath, './/*[' . self::has_class('hmtfood__filter') . ']', $guide);
        $list = self::one($xpath, './*[@id="hmtfood-list"]', $guide);
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $top = self::one($xpath, './*[@data-hmtcb-placement="top"]', $guide);
        $bottom = self::one($xpath, './*[@data-hmtcb-placement="bottom"]', $guide);
        if (!$filter || !$list || !$district || (in_array($topic, array('private_clinics', 'dentistry'), true) && !$top)) {
            return $html;
        }

        $nodes = array('top' => $top, 'list' => $list, 'district' => $district, 'more' => $more, 'bottom' => $bottom);
        $cards = $xpath->query('.//*[' . self::has_class('hmtfood__card') . ']', $list);
        $photo = $layout['hero'];
        $photo['html'] = str_replace('{{listing_count}}', (string) $cards->length, $photo['html']);
        if (!self::hero($xpath, $hero, $photo)) {
            return $html;
        }

        self::add_class($filter, $layout['filter']['class']);
        self::add_class($list, $layout['list']['class']);
        self::set_text(self::one($xpath, './/h2[1]', $list), $layout['list']['title']);
        self::banner($xpath, $top, $layout['top']);
        self::banner($xpath, $bottom, $layout['bottom']);

        if ($topic === 'pharmacies') {
            foreach ($xpath->query('.//strong', $filter) as $label) {
                $label->textContent = '';
            }
            foreach ($xpath->query('.//*[' . self::has_class('hmtfood__filter-row') . ']', $filter) as $index => $row) {
                self::add_class($row, 'hmt-ph-filter-row hmt-ph-filter-row--' . $index);
            }
            foreach ($cards as $index => $card) {
                self::style($card, '--hmt-ph-card-index', (string) $index);
            }
            if (!self::districts($xpath, $district, $layout['district'])) {
                return $html;
            }
        } else {
            foreach ($xpath->query('.//br', $filter) as $line) {
                $line->parentNode->removeChild($line);
            }
            $label = self::one($xpath, '(.//*[' . self::has_class('hmtfood__filter-row') . ']/strong)[1]', $filter);
            if ($label) {
                $label->parentNode->removeChild($label);
            }
        }

        if ($topic === 'opticians') {
            self::optician_label($xpath, $cards);
        }

        // Keep any extensions Core or another integration put in the guide.
        $obsolete = $xpath->query('./*[' . self::has_class('hmtfood__intro') . ' or '
            . self::has_class('hmtfood__directory-intro') . ' or ' . self::has_class('hmtfood__supplement') . ']', $guide);
        foreach ($obsolete as $node) {
            $guide->removeChild($node);
        }
        $before = $list->nextSibling;
        if ($before === $bottom) {
            $before = $bottom ? $bottom->nextSibling : null;
        }
        if ($bottom) {
            $guide->removeChild($bottom);
        }
        $slot = null;
        foreach ($layout['guide'] as $section) {
            $node = self::section($document, $section, $nodes);
            if ($node) {
                $guide->insertBefore($node, $before);
                if (is_array($section) && $slot === null) {
                    $slot = self::one($xpath, './/*[' . self::has_class(ltrim($layout['filter']['slot'], '.')) . ']', $node);
                }
            }
        }
        if (!$slot) {
            return $html;
        }
        $slot->appendChild($filter);

        $after = $more->nextSibling;
        if (!isset($layout['district'])) {
            $shell->removeChild($district);
        }
        foreach ($layout['after'] as $section) {
            $node = self::section($document, $section, $nodes);
            if ($node) {
                $shell->insertBefore($node, $after);
            }
        }
        return self::serialize($fragment, $shell, $topic);
    }

    private static function render_overview(
        DOMXPath $xpath, DOMElement $shell, DOMElement $hero, DOMElement $guide, DOMElement $more, array $layout
    ): bool {
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $title = $district ? self::one($xpath, './/*[@id="hmt-district-title"]', $district) : null;
        if (!$title || !$district || !isset($layout['photo'], $layout['hero'], $layout['guide'], $layout['districts'],
            $layout['related'], $layout['faq'], $layout['register'], $layout['bottom'])) {
            return false;
        }

        $photo = $layout['photo'];
        $photo['html'] = $layout['hero'];
        if (!self::hero($xpath, $hero, $photo)) {
            return false;
        }

        self::add_class($district, 'hmt-health-districts');
        self::set_text($title, 'Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri');
        $classes = preg_split('/\s+/', trim($title->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        $title->setAttribute('class', implode(' ', array_diff($classes, array('hmt-ds-motif'))));
        $title->removeAttribute('style');
        $title->removeAttribute('data-hmt-ds-motif');
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $district),
            'Her ilçede hastane, aile sağlığı ve muayene seçenekleri farklıdır. İlçe kartlarını açarak başvuru yolunu, resmi sağlık birimlerini ve merkeze ulaşım bağlantısını inceleyin.');

        $cards = $xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district);
        if ($cards->length !== count($layout['districts'])) {
            return false;
        }
        $seen = array();
        foreach ($cards as $card) {
            $heading = self::one($xpath, './summary/h3', $card);
            $summary = self::one($xpath, './summary', $card);
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            $name = $heading ? trim($heading->textContent) : '';
            $record = $layout['districts'][$name] ?? null;
            if (!$summary || !$body || !$record || isset($seen[$name])) {
                return false;
            }
            $seen[$name] = true;
            $preview = self::one($xpath, './p', $summary);
            if (!$preview) {
                $preview = $summary->appendChild($shell->ownerDocument->createElement('p'));
            }
            if (!self::replace_children($preview, $record['summary']) || !self::replace_children($body, $record['body'])) {
                return false;
            }
            $emblem = $shell->ownerDocument->createElement('span');
            $emblem->setAttribute('class', 'hmt-health-district__emblem');
            $emblem->setAttribute('aria-hidden', 'true');
            $summary->insertBefore($emblem, $summary->firstChild);
            self::add_class($card, 'hmt-health-district');
        }

        return self::replace_children($guide, $layout['guide'])
            && self::insert_fragment($shell, $layout['related'] . $layout['faq'] . $layout['register'], $district->nextSibling)
            && self::insert_fragment($shell, $layout['bottom'], $more->nextSibling);
    }

    private static function render_medical(
        DOMXPath $xpath, DOMElement $shell, DOMElement $hero, DOMElement $guide, DOMElement $more, array $layout
    ): bool {
        $cover = self::one($xpath, './/*[' . self::has_class('hmtmotion__covertext') . ']', $hero);
        $image = self::one($xpath, './/img', $hero);
        $intro = self::one($xpath, './*[' . self::has_class('hmtfood__intro') . ']', $guide);
        $filter = self::one($xpath, './*[' . self::has_class('hmtfood__filter') . ']', $guide);
        $intro_directory = self::one($xpath, './*[' . self::has_class('hmtfood__directory-intro') . ']', $guide);
        $list = self::one($xpath, './*[@id="hmtfood-list"]', $guide);
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $top = self::one($xpath, './*[@data-hmtcb-topic="medical" and @data-hmtcb-placement="top"]', $guide);
        $bottom = self::one($xpath, './/*[@data-hmtcb-topic="medical" and @data-hmtcb-placement="bottom"]', $shell);
        if (!$cover || !$image || !$intro || !$filter || !$intro_directory || !$list || !$district || !$top || !$bottom) {
            return false;
        }
        $stats = self::one($xpath, './/*[' . self::has_class('hmtfood__stats') . ']', $intro);
        $actions = self::one($xpath, './/*[' . self::has_class('hmtfood__intro-actions') . ']', $intro);
        if (!$stats || !$actions) {
            return false;
        }

        $document = $shell->ownerDocument;
        $photo = $layout['hero'];
        self::add_class($hero, $photo['class']);
        self::hero_image($image, $photo);
        self::set_text(self::one($xpath, './h2', $cover), $photo['title']);
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $cover), $photo['description']);
        self::set_text(self::one($xpath, './/*[' . self::has_class('hmtip__eyebrow') . ']', $cover), $photo['eyebrow']);
        $action = self::one($xpath, '(.//a)[last()]', $actions);
        if ($action) {
            $action->setAttribute('href', $layout['registration_url']);
            self::set_text($action, 'İşletmeni Ücretsiz Ekle');
        }
        $obsolete = self::one($xpath, './/*[' . self::has_class('hmtmotion__button') . ']', $cover);
        if ($obsolete) {
            $parent = $obsolete->parentNode;
            if ($parent->nodeName === 'p' && trim($parent->textContent) === trim($obsolete->textContent)) {
                $parent->parentNode->removeChild($parent);
            } else {
                $parent->removeChild($obsolete);
            }
        }
        $hero_bar = $document->createElement('div');
        $hero_bar->setAttribute('class', 'hmt-medical-hero-discover');
        $hero_bar->appendChild($stats);
        $hero_bar->appendChild($actions);
        $cover->appendChild($hero_bar);
        $guide->removeChild($intro);

        $panel = $document->createElement('section');
        $panel->setAttribute('class', 'hmt-medical-discovery');
        $panel->setAttribute('aria-labelledby', 'hmt-medical-discovery-title');
        $heading = self::one($xpath, './h2', $intro_directory);
        if (!$heading) {
            return false;
        }
        $heading->setAttribute('id', 'hmt-medical-discovery-title');
        self::set_text($heading, $layout['directory']['title']);
        self::add_class($intro_directory, 'hmt-medical-discovery__intro');
        $prose = $document->createElement('div');
        $prose->setAttribute('class', 'hmt-medical-discovery__prose');
        $paragraphs = $xpath->query('./p', $intro_directory);
        foreach ($paragraphs as $index => $paragraph) {
            self::set_text($paragraph, $layout['directory']['copy'][$index] ?? null);
            if (trim($paragraph->textContent) !== '') {
                $prose->appendChild($paragraph);
            } else {
                $intro_directory->removeChild($paragraph);
            }
        }
        $intro_directory->appendChild($prose);
        self::add_class($filter, 'hmt-medical-filter-board hmt-medical-discovery__filters');
        foreach ($xpath->query('.//*[' . self::has_class('hmtfood__filter-row') . ']', $filter) as $index => $group) {
            self::add_class($group, 'hmt-medical-filter-group hmt-medical-filter-group--' . ($index === 0 ? 'district' : 'service'));
            self::medical_icon($document, self::one($xpath, './strong', $group), 'hmt-medical-filter-group__icon', '');
        }
        $hint = $document->createElement('p', 'İlçe ve hizmet türünü seçerek medikal işletmeleri keşfedin');
        $hint->setAttribute('class', 'hmt-medical-discovery__filter-heading');
        $guide->insertBefore($panel, $filter);
        $panel->appendChild($intro_directory);
        $panel->appendChild($hint);
        $panel->appendChild($filter);
        self::set_text(self::one($xpath, './/h2', $top), $layout['top']);
        self::set_text(self::one($xpath, './/h2', $bottom), $layout['bottom']);
        self::set_text(self::one($xpath, './/h2', $list), $layout['directory']['list']);
        self::medical_labels($xpath, $list, $layout['neutral_listing_ids']);
        $supplement = self::one($xpath, './*[' . self::has_class('hmtfood__supplement') . ']', $guide);
        if ($supplement) {
            $supplement->setAttribute('hidden', '');
            $supplement->setAttribute('aria-hidden', 'true');
        }

        self::add_class($district, 'hmt-medical-districts-v2');
        self::set_text(self::one($xpath, './/h2', $district), $layout['districts']['title']);
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $district), $layout['districts']['description']);
        foreach ($xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district) as $card) {
            $summary = self::one($xpath, './summary', $card);
            $title = self::one($xpath, './summary/h3', $card);
            $name = $title ? trim($title->textContent) : '';
            $record = $layout['districts']['entries'][$name] ?? null;
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            if (!$summary || !$record || !$body) {
                continue;
            }
            $preview = self::one($xpath, './p', $summary);
            if ($preview) {
                self::add_class($preview, 'hmt-medical-district__preview');
                self::set_text($preview, $record['preview']);
            }
            self::medical_icon($document, $summary->firstChild, 'hmt-medical-district__seal', '✚', $summary);
            self::set_text(self::one($xpath, './/p', $body), $record['text']);
            $route = self::one($xpath, './/a[' . self::has_class('hmtmotion__button') . ']', $body);
            if ($route) {
                $route->setAttribute('href', 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($record['destination']));
                $route->setAttribute('aria-label', $name . ' ilçe merkezine yol tarifi al');
                self::set_text($route, 'Yol Tarifi Al');
            }
        }

        $nodes = array('top' => $top, 'bottom' => $bottom, 'more' => $more);
        $guide_anchor = $top->nextSibling;
        foreach ($layout['guide'] as $section) {
            $guide->insertBefore(self::section($document, $section, $nodes), $guide_anchor);
        }
        self::add_class($bottom, 'hmt-medical-bottom-banner');
        $after = $more->nextSibling;
        foreach ($layout['after'] as $section) {
            $shell->insertBefore(self::section($document, $section, $nodes), $after);
        }
        return true;
    }

    private static function medical_icon(DOMDocument $document, ?DOMNode $before, string $class, string $text, ?DOMElement $parent = null): void {
        $parent = $parent ?? ($before ? $before->parentNode : null);
        if ($parent) {
            $icon = $document->createElement('span', $text);
            $icon->setAttribute('class', $class);
            $icon->setAttribute('aria-hidden', 'true');
            $parent->insertBefore($icon, $before);
        }
    }

    private static function medical_labels(DOMXPath $xpath, DOMElement $list, array $neutral_ids): void {
        foreach ($xpath->query('.//*[' . self::has_class('hmtfood__card') . ']', $list) as $card) {
            $claim = self::one($xpath, './/a[contains(@href,"listing_id=")]', $card);
            $label = self::one($xpath, './/*[' . self::has_class('hmtfood__listing-label') . ']', $card);
            if (!$label || !$claim) {
                continue;
            }
            $query = parse_url($claim->getAttribute('href'), PHP_URL_QUERY);
            parse_str((string) $query, $values);
            $id = $values['listing_id'] ?? '';
            $existing = trim($label->textContent);
            if (in_array($id, $neutral_ids, true)) {
                $caption = 'TEMEL REHBER KAYDI';
            } elseif (in_array($existing, array('AYLIK ÜYELİK AVANTAJLARI', 'SPONSORLU TANITIM'), true)) {
                $caption = 'HELLO MY ÖNERİYOR';
            } else {
                continue;
            }
            self::set_text($label, $caption);
            $label->setAttribute('aria-label', $caption);
        }
    }

    private static function optician_label(DOMXPath $xpath, DOMNodeList $cards): void {
        foreach ($cards as $card) {
            if (!self::one($xpath, './/*[contains(@src,"zng-059.webp") or contains(@srcset,"zng-059.webp")
                or contains(@data-src,"zng-059.webp") or contains(@data-srcset,"zng-059.webp")]', $card)) {
                continue;
            }
            $label = self::one($xpath, './/*[' . self::has_class('hmtfood__listing-label') . ']', $card);
            if ($label && preg_replace('/\s+/u', ' ', trim($label->textContent)) === 'AYLIK ÜYELİK AVANTAJLARI') {
                $label->textContent = 'HELLO MY TÜRKİYE';
            }
            break;
        }
    }

    private static function hero(DOMXPath $xpath, DOMElement $hero, array $photo): bool {
        $cover = self::one($xpath, './/*[' . self::has_class('hmtmotion__covertext') . ']', $hero);
        $image = self::one($xpath, './/img', $hero);
        if (!$cover || !$image || !self::replace_children($cover, $photo['html'])) {
            return false;
        }
        self::add_class($hero, $photo['class']);
        self::hero_image($image, $photo);
        return true;
    }

    private static function hero_image(DOMElement $image, array $photo): void {
        $image->setAttribute('src', $photo['src']);
        $image->setAttribute('alt', $photo['alt']);
        foreach (array('srcset', 'sizes', 'data-src', 'data-srcset', 'data-sizes', 'loading', 'data-lazy-src', 'data-lazy-srcset') as $attribute) {
            $image->removeAttribute($attribute);
        }
        if (!empty($photo['eager'])) {
            $image->setAttribute('loading', 'eager');
        }
        $image->setAttribute('fetchpriority', 'high');
    }

    private static function serialize(DOMElement $fragment, DOMElement $shell, string $topic): string {
        $shell->setAttribute('data-hmt-guide-first', $topic);

        $result = '';
        foreach ($fragment->childNodes as $child) {
            $result .= $fragment->ownerDocument->saveHTML($child);
        }
        return $result;
    }

    private static function parse(string $html): ?DOMDocument {
        $document = new DOMDocument('1.0', 'UTF-8');
        $flags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD;
        return $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', $flags) ? $document : null;
    }

    private static function one(DOMXPath $xpath, string $query, DOMNode $context): ?DOMElement {
        $node = $xpath->query($query, $context)->item(0);
        return $node instanceof DOMElement ? $node : null;
    }

    private static function has_class(string $class): string {
        return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")';
    }

    private static function add_class(DOMElement $node, string $class): void {
        $node->setAttribute('class', trim($node->getAttribute('class') . ' ' . $class));
    }

    private static function set_text(?DOMElement $node, ?string $text): void {
        if ($node && $text !== null) {
            $node->textContent = $text;
        }
    }

    private static function style(DOMElement $node, string $property, string $value): void {
        $style = rtrim($node->getAttribute('style'), '; ');
        $node->setAttribute('style', ($style === '' ? '' : $style . ';') . $property . ':' . $value);
    }

    private static function section(DOMDocument $document, $section, array $nodes): ?DOMElement {
        if (is_string($section)) {
            return $nodes[$section] ?? null;
        }
        $node = $document->createElement('section');
        $node->setAttribute('class', $section['class']);
        if (isset($section['id'])) {
            $node->setAttribute('id', $section['id']);
        }
        return self::replace_children($node, $section['html']) ? $node : null;
    }

    private static function replace_children(DOMElement $target, string $html): bool {
        $fragment = self::parse($html);
        if (!$fragment) {
            return false;
        }
        while ($target->firstChild) {
            $target->removeChild($target->firstChild);
        }
        self::import_children($target, $fragment, null);
        return true;
    }

    private static function insert_fragment(DOMElement $target, string $html, ?DOMNode $before): bool {
        $fragment = self::parse($html);
        if (!$fragment) {
            return false;
        }
        self::import_children($target, $fragment, $before);
        return true;
    }

    private static function import_children(DOMElement $target, DOMDocument $fragment, ?DOMNode $before): void {
        foreach ($fragment->documentElement->childNodes as $node) {
            $target->insertBefore($target->ownerDocument->importNode($node, true), $before);
        }
    }

    private static function banner(DOMXPath $xpath, ?DOMElement $banner, array $config): void {
        if (!$banner || !$config['class']) {
            return;
        }
        self::add_class($banner, $config['class']);
        $head = self::one($xpath, './/*[' . self::has_class('hmtcb-zone-head') . ']', $banner);
        if ($head) {
            foreach ($config['labels'] as $tag => $text) {
                self::set_text(self::one($xpath, './/' . $tag, $head), $text);
            }
        }
    }

    private static function districts(DOMXPath $xpath, DOMElement $district, array $layout): bool {
        $heading = self::one($xpath, './/*[@id="hmt-district-title"]', $district);
        if (!$heading) {
            return false;
        }
        self::add_class($district, $layout['class']);
        self::set_text($heading, $layout['title']);
        $heading->setAttribute('data-hmt-ds-motif', $layout['motif']);
        self::style($heading, '--hmt-ds-icon', $layout['style']);
        self::set_text(self::one($xpath, './p', $district), $layout['description']);

        $cards = $xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district);
        if ($cards->length !== count($layout['cards'])) {
            return false;
        }
        foreach ($cards as $index => $card) {
            $title = self::one($xpath, './summary/h3', $card);
            $summary = self::one($xpath, './summary', $card);
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            $info = $title ? ($layout['cards'][trim($title->textContent)] ?? null) : null;
            if (!$summary || !$body || !$info) {
                return false;
            }
            $preview = self::one($xpath, './p', $summary);
            if (!$preview) {
                $preview = $summary->appendChild($card->ownerDocument->createElement('p'));
            }
            self::replace_children($preview, $info['preview']);
            self::replace_children($body, $info['html']);
            self::style($card, '--hmt-ph-district-index', (string) $index);
        }
        return true;
    }
}
