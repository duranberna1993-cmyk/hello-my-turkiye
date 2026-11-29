<?php
// Exact assertions used for the 29 November first-response acceptance.
[$script, $htmlFile, $mode] = $argv;
$html = file_get_contents($htmlFile);
if (!is_string($html)) exit(4);
$dom = new DOMDocument();
@$dom->loadHTML($html, LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);
$q = new DOMXPath($dom);
$guide = $q->query('//*[@data-hmt-guide-first="hearing_aids"]')->item(0);
$classes = ' ' . preg_replace('/\s+/', ' ', $q->evaluate('string(//body/@class)')) . ' ';
$css = $q->query('//link[contains(@href,"/hearing.css")]')->length > 0;
$lang = $q->evaluate('string(//html/@lang)');
$title = $guide ? trim($q->evaluate('string(.//*[contains(concat(" ",normalize-space(@class)," ")," hmtip__hero ")]//h2[1])', $guide)) : '';
$found = [];
if ($guide) foreach ($q->query('.//*[@id="hmtfood-list"]//a[contains(@href,"listing_id=")]', $guide) as $link) {
    parse_str((string) parse_url($link->getAttribute('href'), PHP_URL_QUERY), $values);
    if (isset($values['listing_id']) && !in_array($values['listing_id'], $found, true)) $found[] = $values['listing_id'];
}
printf("%s marker=%d css=%d common=%d lang=%s ids=%s title=%s\n", $mode, (bool) $guide, $css,
    strpos($classes, ' hmt-registry-health ') !== false, $lang, implode(',', $found), $title);
if (!$guide || !$css || strpos($classes, ' hmt-registry-health ') === false || $found !== ['9214','9215','9216'] || !$title) exit(5);
if ($mode === 'EN' ? !preg_match('/^en(?:-|$)/i', $lang) || !preg_match('/hearing/i', $title) : !preg_match('/^tr(?:-|$)/i', $lang)) exit(6);
