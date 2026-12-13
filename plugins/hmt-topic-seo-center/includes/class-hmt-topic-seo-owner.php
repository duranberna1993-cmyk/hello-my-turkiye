<?php

final class HMT_Topic_SEO_Owner {
    private const STAGING = 'https://hellomyturkiye.com/hmt-test';
    private const PREFIX = '/hmt-test';

    public static function resolve(string $home, int $id, string $request): ?array {
        if ($home !== self::STAGING) return null;
        $profiles = require __DIR__ . '/profiles.php';
        foreach ($profiles as $city => $topics) {
            foreach ($topics as $topic => $config) {
                foreach ($config['translations'] as $lang => $translation) {
                    $path = $translation['root'] . '?hmt_konu=' . rawurlencode($topic);
                    if ($translation['id'] !== $id || $request !== self::PREFIX . $path) continue;
                    $alternates = [];
                    foreach ($config['translations'] as $code => $alternate) {
                        $alternates[$code] = [
                            'url' => $home . $alternate['root'] . '?hmt_konu=' . rawurlencode($topic),
                            'locale' => $alternate['locale'],
                        ];
                    }
                    return $translation + [
                        'lang' => $lang, 'site' => $home . '/', 'city' => $city, 'topic' => $topic,
                        'canonical' => $home . $path, 'alternates' => $alternates,
                        'cover' => $home . $config['cover'],
                        'legacySchemaId' => $config['legacySchemaId'],
                        'cardIdPattern' => $config['cardIdPattern'],
                        'cityLabel' => $config['cityLabel'],
                    ];
                }
            }
        }
        return null;
    }

    public static function normalize(string $html, array $profile): string {
        if (!preg_match('~\A(.*?<head\b[^>]*>)(.*?)(</head\s*>)(.*)\z~is', $html, $parts)
            || strpos($parts[2], 'id="hmt-topic-seo-owner"') !== false) return $html;

        $head = $parts[2];
        $body = $parts[4];
        $rank = null;
        $topic = null;
        $think = false;
        $malformed = false;
        $robots = [];
        // Match scripts/styles/comments as complete units so tag-like strings inside them are never rewritten.
        $head = preg_replace_callback(
            '~<!--.*?-->|<(script|style|title)\b([^>]*)>.*?</\1\s*>|<(meta|link)\b[^>]*>~is',
            static function ($match) use ($profile, &$rank, &$topic, &$think, &$malformed, &$robots) {
                $tag = strtolower(($match[1] ?? '') ?: ($match[3] ?? ''));
                if ($tag === 'script') {
                    $a = self::attrs($match[2]);
                    if (($a['type'] ?? '') !== 'application/ld+json') return $match[0];
                    $rankBlock = self::hasClass($a, 'rank-math-schema');
                    $topicBlock = ($a['id'] ?? '') === $profile['legacySchemaId'];
                    $thinkBlock = ($a['data-thinkrank'] ?? '') === 'schema-graph';
                    if (!$rankBlock && !$topicBlock && !$thinkBlock) return $match[0];
                    $json = json_decode(substr($match[0], strpos($match[0], '>') + 1, strrpos($match[0], '<') - strpos($match[0], '>') - 1), true);
                    if (!is_array($json) || ($rankBlock && $rank !== null) || ($topicBlock && $topic !== null) || ($thinkBlock && $think)) {
                        $malformed = true;
                    }
                    if ($rankBlock) $rank = $json;
                    if ($topicBlock) $topic = $json;
                    if ($thinkBlock) $think = true;
                    return '';
                }
                if ($tag === 'title') return '';
                if ($tag !== 'meta' && $tag !== 'link') return $match[0];
                $a = self::attrs($match[0]);
                if ($tag === 'link') {
                    return ($a['rel'] ?? '') === 'canonical' || (($a['rel'] ?? '') === 'alternate' && isset($a['hreflang'])) ? '' : $match[0];
                }
                $key = strtolower($a['name'] ?? $a['property'] ?? '');
                if ($key === 'robots') {
                    $robots = array_merge($robots, preg_split('/\s*,\s*/', strtolower($a['content'] ?? ''), -1, PREG_SPLIT_NO_EMPTY));
                    return '';
                }
                return $key === 'description' || strpos($key, 'og:') === 0 || strpos($key, 'twitter:') === 0 ? '' : $match[0];
            },
            $head
        );

        if ($malformed || !$think || !isset($rank['@graph']) || !is_array($rank['@graph'])
            || !in_array('noindex', $robots, true) || !in_array('nofollow', $robots, true)) return $html;

        // The candidate is atomic: if the expected hero or original H1 is missing, keep the original output.
        if (!preg_match('~<header\b[^>]*class="[^"]*\bhmtmotion__cover\b[^"]*"[^>]*>.*?</header>~is', $body, $hero)
            || !preg_match('~<img\b[^>]*>~is', $hero[0], $image)) return $html;
        $heroImage = self::attrs($image[0]);
        if (($heroImage['src'] ?? '') !== $profile['cover']) return $html;
        $newHero = preg_replace('~<h2(\s*)>([^<]+)</h2\s*>~i', '<h1 class="hmt-seo-topic-heading">$2</h1>', $hero[0], 1, $promoted);
        if ($promoted !== 1 || !preg_match('~<h1\b[^>]*class="entry-title"[^>]*>[^<]+</h1\s*>~i', $body, $rootHeading, PREG_OFFSET_CAPTURE)) return $html;
        $body = str_replace($hero[0], $newHero, $body, $heroCount);
        if ($heroCount !== 1) return $html;
        $oldHeading = $rootHeading[0][0];
        $body = str_replace($oldHeading, preg_replace('~<(/?)h1\b~i', '<$1div', $oldHeading), $body, $rootCount);
        if ($rootCount !== 1) return $html;

        $graph = self::graph($rank['@graph'], $topic, $profile, $body);
        if (!$graph) return $html;

        $owner = self::head($profile, $heroImage['alt'] ?? '', $robots, $graph);
        return $parts[1] . $head . $owner . $parts[3] . $body;
    }

    private static function graph(array $nodes, ?array $topic, array $p, string $body): array {
        $url = $p['canonical'];
        $pageId = $url . '#webpage';
        $imageId = $url . '#primaryimage';
        $webPage = null;
        $graph = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) return [];
            $types = (array) ($node['@type'] ?? []);
            if (in_array('WebPage', $types, true)) {
                if ($webPage !== null) return [];
                $webPage = $node;
                continue;
            }
            // A directory is not a blog article. Keep site/publisher/person entities and rebuild the page's graph.
            if (array_intersect($types, ['ImageObject', 'BreadcrumbList', 'BlogPosting', 'Article'])) continue;
            $graph[] = $node;
        }
        if (!$webPage || ($webPage['url'] ?? '') !== $url) return [];
        if ($topic && (($topic['@id'] ?? '') !== $pageId || ($topic['@type'] ?? '') !== 'CollectionPage')) return [];
        $page = [
            '@type' => 'CollectionPage', '@id' => $pageId, 'url' => $url,
            'name' => $p['title'], 'description' => $p['description'], 'inLanguage' => $p['schemaLang'],
            'primaryImageOfPage' => ['@id' => $imageId],
            'breadcrumb' => ['@id' => $url . '#breadcrumb'],
        ];
        foreach (['isPartOf', 'datePublished', 'dateModified'] as $key) {
            if (isset($webPage[$key])) $page[$key] = $webPage[$key];
        }
        if (isset($topic['mainEntity']) && ($topic['mainEntity']['@type'] ?? '') === 'ItemList') {
            $page['mainEntity'] = $topic['mainEntity'];
        }
        $cards = self::directoryItems($body, $url, $p['cardIdPattern']);
        if ($cards) {
            $listing = ['@type' => 'ItemList', '@id' => $url . '#business-list', 'name' => $p['directoryLabel'],
                'numberOfItems' => count($cards), 'itemListElement' => $cards];
            $graph[] = $listing;
            $ref = ['@id' => $listing['@id']];
            $page['mainEntity'] = isset($page['mainEntity']) ? [$page['mainEntity'], $ref] : $ref;
        }
        $crumbs = [];
        foreach ([[$p['homeLabel'], $p['site']], [$p['cityLabel'], self::STAGING . $p['root']], [$p['topicLabel'], $url]] as $i => $crumb) {
            $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1]];
        }
        $graph[] = ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs];
        $graph[] = ['@type' => 'ImageObject', '@id' => $imageId, 'url' => $p['cover'], 'contentUrl' => $p['cover']];
        $graph[] = $page;
        return $graph;
    }

    private static function directoryItems(string $body, string $url, string $idPattern): array {
        preg_match_all('~<article\b([^>]*)>(.*?)</article>~is', $body, $articles, PREG_SET_ORDER);
        $items = [];
        $seen = [];
        foreach ($articles as $article) {
            $attrs = self::attrs($article[1]);
            $id = $attrs['id'] ?? '';
            if (!self::hasClass($attrs, 'hmtfood__card') || !preg_match($idPattern, $id)
                || isset($seen[$id]) || !preg_match('~<h3\b[^>]*>(.*?)</h3>~is', $article[2], $name)) continue;
            $seen[$id] = true;
            $items[] = ['@type' => 'ListItem', 'position' => count($items)+1,
                'name' => trim(html_entity_decode(strip_tags($name[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                'url' => $url . '#' . $id];
        }
        return $items;
    }

    private static function head(array $p, string $alt, array $robots, array $graph): string {
        $esc = static function ($value) { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
        $meta = static function ($attr, $key, $value) use ($esc) {
            return '<meta ' . $attr . '="' . $key . '" content="' . $esc($value) . '">' . "\n";
        };
        $json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
        $out = '<title>' . $esc($p['title']) . "</title>\n"
            . $meta('name', 'description', $p['description'])
            . $meta('name', 'robots', implode(', ', array_unique(array_diff($robots, ['index', 'follow']))))
            . '<link rel="canonical" href="' . $esc($p['canonical']) . '">' . "\n";
        foreach ($p['alternates'] as $code => $altRoute) {
            $out .= '<link rel="alternate" hreflang="' . $esc($code) . '" href="' . $esc($altRoute['url']) . '">' . "\n";
        }
        foreach (['locale' => $p['locale'], 'site_name' => 'Hello My Türkiye', 'type' => 'website',
            'url' => $p['canonical'], 'title' => $p['title'], 'description' => $p['description'],
            'image' => $p['cover'], 'image:alt' => $alt] as $key => $value) $out .= $meta('property', 'og:' . $key, $value);
        foreach ($p['alternates'] as $code => $altRoute) {
            if ($code !== $p['lang']) $out .= $meta('property', 'og:locale:alternate', $altRoute['locale']);
        }
        foreach (['card' => 'summary_large_image','title' => $p['title'],'description' => $p['description'],
            'image' => $p['cover'],'image:alt' => $alt] as $key => $value) $out .= $meta('name', 'twitter:' . $key, $value);
        $out .= '<script type="application/ld+json" id="hmt-topic-seo-owner">' . $json . "</script>\n";
        return $out . '<style id="hmt-topic-seo-heading">' . file_get_contents(__DIR__ . '/../assets/heading.css') . "</style>\n";
    }

    private static function attrs(string $tag): array {
        preg_match_all('/([\w:-]+)\s*=\s*(["\x27])(.*?)\2/s', $tag, $matches, PREG_SET_ORDER);
        $attrs = [];
        foreach ($matches as $match) $attrs[strtolower($match[1])] = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $attrs;
    }

    private static function hasClass(array $attrs, string $class): bool {
        return in_array($class, preg_split('/\s+/', $attrs['class'] ?? ''), true);
    }
}
