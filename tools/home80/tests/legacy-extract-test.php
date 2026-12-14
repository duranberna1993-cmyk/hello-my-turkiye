<?php
// Offline fixture for the shared legacy-home reader. No WordPress is loaded.
define('ABSPATH', __DIR__.'/');
function add_filter(...$args) {}
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function wp_strip_all_tags($s){return strip_tags($s);}
function remove_accents($s){return strtr($s,['ü'=>'u','Ü'=>'U','ş'=>'s','Ş'=>'S','ı'=>'i','İ'=>'I','ç'=>'c','Ç'=>'C','ö'=>'o','Ö'=>'O','ğ'=>'g','Ğ'=>'G']);}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$s));}
function sanitize_title($s){return trim(preg_replace('/[^a-z0-9]+/','-',strtolower(remove_accents((string)$s))),'-');}
function home_url($path='/'){return 'https://staging.hellomyturkiye.com'.($path==='/'?'':$path);}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
require '/workspace/plugins/hmt-zonguldak-home-refine/includes/home-fields.php';

// 1. Relative and lazy-loaded photos belong to the same card.
$html=<<<'HTML'
<div class="page">
  <header class="hero"><h1>Bolu Rehberi</h1><p>Bolu giriş metni.</p>
    <div class="kapak" data-src="/wp-content/uploads/2026/11/bolu-kapak.jpg"></div>
  </header>
  <div class="places">
    <article class="place-card"><img data-src="/wp-content/uploads/abant.jpg"><h3>Abant Gölü</h3><p>Göl çevresinde yürüyüş parkuru bulunur.</p></article>
    <article class="place-card"><img src="https://staging.hellomyturkiye.com/wp-content/uploads/yedigoller.jpg"><h3>Yedigöller</h3><p>Sonbaharda yedi göl ayrı renk alır.</p></article>
  </div>
</div>
HTML;
$data=hmth_extract_existing_home($html,'Bolu','tr');
check(($data['cover']??'')==='https://staging.hellomyturkiye.com/wp-content/uploads/2026/11/bolu-kapak.jpg','relative cover resolves on the same site');
check(count($data['stories']??[])===2,'both generic place cards extracted');
$story=array_values($data['stories'])[0];
check($story[2]==='https://staging.hellomyturkiye.com/wp-content/uploads/abant.jpg','lazy data-src stays with its own card');
check(array_values($data['stories'])[1][2]==='https://staging.hellomyturkiye.com/wp-content/uploads/yedigoller.jpg','second card keeps its own photo');
check(hmth_existing_image_host_allowed('hellomyturkiye.com'),'main domain is the same site as staging');
check(hmth_existing_image_host_allowed('cdn.hellomyturkiye.com'),'site subdomain accepted');
check(!hmth_existing_image_host_allowed('baska-site.example'),'foreign image host rejected');

// 2. JSON-shaped title/text data is read without executing it.
$json=<<<'HTML'
<div class="ht-wrapper"><section class="ht-hero"><h1>Bursa Rehberi</h1><p>Giriş.</p></section>
<script type="application/json">{"kale":{"title":"Bursa Kalesi","text":"Bizans döneminden kalan surlar."},"muz":{"title":"Bursa Müzesi","text":"Arkeoloji koleksiyonu."}}</script>
<a class="ht-interest-card" onclick="openFullDetail(event, 'kale')" style="background-image:url('https://images.pexels.com/photos/12/kale.jpg')">Kale</a>
<a class="ht-interest-card" onclick="openFullDetail(event, 'muz')" style="background-image:url('https://images.pexels.com/photos/13/muz.jpg')">Müze</a>
</div>
HTML;
$jsonData=hmth_extract_existing_home($json,'Bursa','tr');
check(count($jsonData['stories']??[])===2,'JSON title/text pairs recognized');
check((array_values($jsonData['stories'])[0][1]??'')!=='','JSON story copy kept on its own card');

// 3. Known district names are matched; a numbered placeholder is not a district.
$prov=['districts'=>['Mengen','Gerede','Mudurnu']];
$districtHtml=<<<'HTML'
<div class="x"><section class="hero"><h1>Bolu</h1><p>Giriş.</p></section>
<div class="ilce-card"><h4>Mengen</h4><p>Mengen ilçesi tanıtımı.</p><a href="https://www.mengen.bel.tr/">Resmî site</a></div>
<div class="ilce-card"><h4>1. İlçe</h4><p>Yer tutucu.</p></div>
<div class="ilce-card"><h4>Başka Şehir</h4><p>Bu ilçe bu ile ait değil.</p></div>
</div>
HTML;
$districtData=hmth_extract_existing_home($districtHtml,'Bolu','tr',$prov);
check(array_keys($districtData['districts']??[])===['mengen'],'known district matched, placeholder and foreign name rejected');
check(($districtData['districts']['mengen']['official']??'')==='https://www.mengen.bel.tr/','own official link kept');

// 4. A photo named after another province is not used.
$provCatalog=['districts'=>[],'_catalog'=>['bolu'=>[], 'bursa'=>[]]];
$cross=<<<'HTML'
<div><section class="hero"><h1>Bolu</h1><p>Giriş.</p></section>
<article class="place-card"><img src="/wp-content/uploads/bursa-uludag.jpg"><h3>Bir yer</h3><p>Bu kartın açıklaması vardır.</p></article></div>
HTML;
$crossData=hmth_extract_existing_home($cross,'Bolu','tr',$provCatalog);
check((array_values($crossData['stories'])[0][2]??'x')==='','another province photo is rejected');

// 5. Only the selected locale is read.
$bilingual=<<<'HTML'
<div><section class="hero"><h1>Bolu</h1><p>Giriş.</p></section>
<article class="place-card"><img src="https://images.pexels.com/photos/1/a.jpg"><h3>Abant</h3><p>Göl yürüyüşü için uygundur.</p></article></div>
HTML;
check(count(hmth_extract_existing_home($bilingual,'Bolu','en')['stories']??[])===1,'same-language card read');
check(hmth_extract_existing_home($bilingual,'Bartın','tr')===[],'wrong city identity rejected');

// 6. A background image declared in embedded CSS is still this card's photo.
$cssCard=<<<'HTML'
<div><section class="hero"><h1>Bolu</h1><p>Giriş.</p></section>
<style>.kart-foto{background-image:url('/wp-content/uploads/kart.jpg')}</style>
<article class="place-card"><div class="kart-foto"></div><h3>CSS Kart</h3><p>Bu kartın açıklaması yeterince uzundur.</p></article></div>
HTML;
$cssData=hmth_extract_existing_home($cssCard,'Bolu','tr');
check((array_values($cssData['stories'])[0][2]??'')==='https://staging.hellomyturkiye.com/wp-content/uploads/kart.jpg','embedded CSS background stays with its card');
