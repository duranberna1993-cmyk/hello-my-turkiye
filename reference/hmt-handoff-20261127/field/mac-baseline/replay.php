<?php
// Compare the review candidate against the new browser archive. No WordPress options or network.
require '/seo-overlay/class-atomic-preview.php';
$base = 'https://hellomyturkiye.com/hmt-test';
$routes = ['tr'=>$base.'/sehirler/zonguldak/?hmt_konu=dentistry','en'=>$base.'/en/cities/zonguldak/?hmt_konu=dentistry'];
$titles = ['tr'=>['Zonguldak Diş Sağlığı Rehberi','Zonguldak diş sağlığı rehberi, diş klinikleri ve kamu ağız ve diş sağlığı merkezleri.'],
    'en'=>['Dental Health in Zonguldak','Explore dental clinics and public oral and dental health centres in Zonguldak.']];
foreach ($routes as $lang=>$url) {
    $html=file_get_contents('/mac/dentistry-'.$lang.'-initial.html');
    $profile=['page_id'=>$lang==='tr'?6984:6985,'lang'=>$lang,'canonical'=>$url,'hreflang'=>$routes,
        'title'=>$titles[$lang][0],'description'=>$titles[$lang][1],
        'cover'=>$base.'/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg'];
    preg_match_all('~<header\b[^>]*class\s*=\s*(["\x27])[^"\x27]*\bhmtmotion__cover\b[^"\x27]*\1[^>]*>.*?</header\s*>~is',$html,$hero);
    $tags=[];
    foreach (['rank'=>' class="rank-math-schema"','think'=>' data-thinkrank="schema-graph"','legacy'=>' id="hmt-dentistry-schema"'] as $key=>$attr) {
        if (preg_match('~<script type="application/ld\+json"'.preg_quote($attr,'~').'>.*?</script\s*>~is',$html,$tag)) {
            $tags[$key]=hash('sha256',$tag[0]);
        }
    }
    if(count($hero[0])!==1) throw new RuntimeException('Unexpected hero count '.$lang);
    $evidence=['purpose'=>'offline_review','html_sha256'=>hash('sha256',$html),'hero_sha256'=>hash('sha256',$hero[0][0]),'schema_sha256'=>$tags];
    $result=HMT_SEO_Dentistry_Atomic_Preview::review($html,$profile,$evidence);
    $output=$result['html'];
    if ($result['status']==='offline_preview_only') file_put_contents('/mac/dentistry-'.$lang.'-offline.html',$output);
    echo json_encode(['route'=>$lang,'status'=>$result['status'],'reason'=>$result['reason']??null,
        'source'=>$evidence,'output_sha256'=>hash('sha256',$output),'runtime_approved'=>false])."\n";
}
