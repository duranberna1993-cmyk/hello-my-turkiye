<?php
/** HMT offline pool audit. CLI only, no WordPress writes. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = __DIR__ . '/data';
$m = json_decode((string) file_get_contents($root.'/manifest.json'), true);
$errors = []; $warnings=[]; $stats=['topics'=>0,'provinces'=>0,'shards'=>0,'slots'=>0,'approved'=>0,'draft'=>0,'empty'=>0];
if (!is_array($m) || !isset($m['topics'],$m['provinces'],$m['routes'])) { fwrite(STDERR,"Invalid manifest\n");exit(2); }
$topics=$m['topics']; $cities=array_keys($m['provinces']); $stats['topics']=count($topics);$stats['provinces']=count($cities);
if (count(array_unique($topics))!==21 || count($cities)!==81) $errors[]='Expected 21 distinct topics and 81 provinces';
foreach ($topics as $topic) {
  if (!preg_match('/^[a-z_]+$/D',$topic)) {$errors[]="Invalid topic: $topic";continue;}
  $parts=(int)($m['topic_parts'][$topic]??5);
  if ($parts<1||$parts>32) {$errors[]="Invalid part count: $topic";continue;}
  $seen=[];
  for ($i=1;$i<=$parts;$i++) {
    $file=sprintf('%s/%s/part-%02d.json',$root,$topic,$i); $stats['shards']++;
    $d=is_file($file)?json_decode((string)file_get_contents($file),true):null;
    if (!is_array($d)||($d['topic']??null)!==$topic||($d['part']??null)!==$i||!is_array($d['cities']??null)) {$errors[]="Invalid shard: $topic/$i";continue;}
    foreach ($d['cities'] as $city=>$langs) {
      if (!isset($m['provinces'][$city])) {$errors[]="Unknown province: $topic/$city";continue;}
      if (isset($seen[$city])) $errors[]="Duplicate province: $topic/$city";
      $seen[$city]=$i;
      if (!is_array($langs)||!array_key_exists('tr',$langs)||!array_key_exists('en',$langs)) {$errors[]="Missing language slots: $topic/$city";continue;}
      foreach (['tr','en'] as $lang) {
        $stats['slots']++;$r=$langs[$lang];
        if ($r===null) {$stats['empty']++;continue;}
        if (!is_array($r)) {$errors[]="Non-object content: $topic/$city/$lang";continue;}
        if (($r['editorial_status']??'')!=='approved') {$stats['draft']++;continue;}
        $stats['approved']++;
        foreach (['title','content'] as $f) if (!is_string($r[$f]??null)||trim($r[$f])==='') $errors[]="Approved missing $f: $topic/$city/$lang";
        if (!is_array($r['sources']??null)||!count($r['sources'])) {$errors[]="Approved missing sources: $topic/$city/$lang";continue;}
        foreach ($r['sources'] as $url) if (!is_string($url)||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||!parse_url($url,PHP_URL_HOST)) $errors[]="Unsafe source: $topic/$city/$lang";
      }
    }
  }
  foreach ($cities as $city) {
    if (!isset($seen[$city])) $errors[]="Missing province: $topic/$city";
    $expected=(int)($m['topic_routes'][$topic][$city]??$m['routes'][$city]??0);
    if (($seen[$city]??0)!==$expected) $errors[]="Route mismatch: $topic/$city";
  }
}
if ($stats['approved']===0) $warnings[]='No approved content: all pools remain placeholders';
echo json_encode(['status'=>count($errors)?'FAIL':'PASS','stats'=>$stats,'warnings'=>$warnings,'errors'=>$errors],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),"\n";
exit(count($errors)?1:0);
