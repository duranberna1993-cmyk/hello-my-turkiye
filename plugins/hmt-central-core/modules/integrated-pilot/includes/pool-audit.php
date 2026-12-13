<?php
/** CLI-only read-only manifest and shard integrity audit. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
$m = json_decode((string) file_get_contents($root . '/data/manifest.json'), true);
$errors = array(); $warnings = array(); $counts = array('topics'=>0,'provinces'=>0,'shards'=>0,'approved'=>0);
if (!is_array($m) || !isset($m['topics'], $m['routes']) || !is_array($m['topics']) || !is_array($m['routes'])) {
    fwrite(STDERR, "Invalid manifest\n"); exit(2);
}
$counts['topics'] = count($m['topics']); $counts['provinces'] = count($m['routes']);
if ($counts['topics'] !== 21) { $errors[] = 'Expected 21 topics'; }
if ($counts['provinces'] !== 81) { $errors[] = 'Expected 81 provinces'; }
if (count(array_unique($m['topics'])) !== count($m['topics'])) { $errors[] = 'Duplicate topics'; }
foreach ($m['topics'] as $topic) {
    if (!is_string($topic) || !preg_match('/^[a-z][a-z0-9_]*$/D', $topic)) { $errors[] = 'Invalid topic key'; continue; }
    $parts = isset($m['topic_parts'][$topic]) ? (int)$m['topic_parts'][$topic] : 5;
    if ($parts < 1 || $parts > 32) { $errors[] = "$topic invalid part count"; continue; }
    $by_part = array();
    foreach ($m['routes'] as $city=>$default) {
        if (!is_string($city) || !preg_match('/^[a-z][a-z0-9-]*$/D', $city)) { $errors[] = 'Invalid province slug'; continue; }
        $part = isset($m['topic_routes'][$topic][$city]) ? (int)$m['topic_routes'][$topic][$city] : (int)$default;
        if ($part < 1 || $part > $parts) { $errors[] = "$topic/$city invalid route"; continue; }
        $by_part[$part][] = $city;
    }
    for ($part=1; $part<=$parts; $part++) {
        $path = sprintf('%s/data/%s/part-%02d.json', $root, $topic, $part);
        if (!is_file($path)) { $errors[] = "Missing $topic part $part"; continue; }
        $data = json_decode((string)file_get_contents($path), true);
        if (!is_array($data) || ($data['topic']??null)!==$topic || ($data['part']??null)!==$part || !is_array($data['cities']??null)) {
            $errors[] = "Invalid shard $topic/$part"; continue;
        }
        $counts['shards']++;
        $expected = $by_part[$part] ?? array();
        foreach ($expected as $city) {
            if (!array_key_exists($city, $data['cities'])) { $errors[] = "Missing city $topic/$city"; }
        }
        foreach ($data['cities'] as $city=>$languages) {
            if (!in_array($city, $expected, true)) { $errors[] = "Misrouted city $topic/$city"; continue; }
            foreach (array('tr','en') as $lang) {
                if (!array_key_exists($lang, $languages)) { $errors[] = "Missing language $topic/$city/$lang"; continue; }
                $r = $languages[$lang];
                if ($r === null) { continue; } // Explicit empty slot, not fabricated content.
                if (!is_array($r)) { $errors[] = "Invalid record $topic/$city/$lang"; continue; }
                if (($r['editorial_status']??'')==='approved') {
                    $counts['approved']++;
                    if (empty($r['title']) || empty($r['content']) || empty($r['sources']) || !is_array($r['sources'])) { $errors[] = "Incomplete approved record $topic/$city/$lang"; }
                    foreach (($r['sources']??array()) as $url) {
                        if (!is_string($url) || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https') { $errors[] = "Invalid source $topic/$city/$lang"; }
                    }
                }
            }
        }
    }
}
if ($counts['approved']===0) { $warnings[]='No approved real content yet'; }
echo json_encode(array('counts'=>$counts,'errors'=>$errors,'warnings'=>$warnings,'passed'=>!$errors), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),"\n";
exit($errors?1:0);
