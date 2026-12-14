<?php
// Offline fixture for the single-footer rule on shared province homes.
define('ABSPATH', __DIR__.'/');
function add_action(...$args){}
function add_filter(...$args){}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function remove_accents($s){return $s;}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function sanitize_title($s){return sanitize_key(str_replace(' ','-',(string)$s));}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
require '/workspace/plugins/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php';
$html='<html><body><main>İÇERİK</main>'
 .'<footer class="hmtmotion__footer">YENİ FOOTER</footer>'
 .'<footer class="site-footer" id="colophon"><div>ESKİ FOOTER</div></footer>'
 .'</body></html>';
$out=hmth_strip_extra_footers($html);
check(substr_count(strtolower($out),'<footer')===1,'exactly one footer remains');
check(strpos($out,'YENİ FOOTER')!==false && strpos($out,'ESKİ FOOTER')===false,'shared footer wins, theme footer removed');
check(strpos($out,'İÇERİK')!==false,'main content untouched');
$two='<main>x</main><footer class="hmtmotion__footer">BİR</footer><footer class="hmtmotion__footer">İKİ</footer>';
$out2=hmth_strip_extra_footers($two);
check(substr_count(strtolower($out2),'<footer')===1 && strpos($out2,'BİR')!==false && strpos($out2,'İKİ')===false,'second motion footer removed');
$none='<main>x</main><footer class="site-footer">TEK</footer>';
check(hmth_strip_extra_footers($none)===$none,'without a shared footer nothing is deleted');
$nested='<main>x</main><footer class="hmtmotion__footer">YENİ</footer><footer class="site-footer"><footer class="inner">İÇ</footer>ESKİ</footer>';
check(substr_count(strtolower(hmth_strip_extra_footers($nested)),'<footer')===1,'nested theme footer removed as one block');
$scripts='<main>x</main><footer class="hmtmotion__footer">YENİ</footer>'
 .'<footer class="site-footer"><script>var footerInline=1;</script><style>.footer-only{color:red}</style>ESKİ</footer>'
 .'<script>var afterWpFooter=1;</script>';
$outScripts=hmth_strip_extra_footers($scripts);
check(strpos($outScripts,'var footerInline=1;')!==false && strpos($outScripts,'.footer-only')!==false,'footer scripts and styles preserved');
check(strpos($outScripts,'var afterWpFooter=1;')!==false,'scripts after wp_footer untouched');
check(strpos($outScripts,'ESKİ')===false,'only the old footer markup removed');
