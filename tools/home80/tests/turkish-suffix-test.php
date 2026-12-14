<?php
// Offline fixture for the single Turkish proper-noun helper used by every province.
define('ABSPATH', __DIR__.'/');
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
require '/workspace/plugins/hmt-central-core/includes/hmt-tr-text.php';
$exact=[
 'Düzce'=>['da'=>'Düzce’de','a'=>'Düzce’ye','dan'=>'Düzce’den','in'=>'Düzce’nin','i'=>'Düzce’yi'],
 'Bursa'=>['da'=>'Bursa’da','a'=>'Bursa’ya','dan'=>'Bursa’dan','in'=>'Bursa’nın','i'=>'Bursa’yı'],
 'Bolu'=>['da'=>'Bolu’da','a'=>'Bolu’ya','dan'=>'Bolu’dan','in'=>'Bolu’nun','i'=>'Bolu’yu'],
 'Zonguldak'=>['da'=>'Zonguldak’ta','a'=>'Zonguldak’a','dan'=>'Zonguldak’tan','in'=>'Zonguldak’ın','i'=>'Zonguldak’ı'],
 'Sinop'=>['da'=>'Sinop’ta','a'=>'Sinop’a','dan'=>'Sinop’tan','in'=>'Sinop’un','i'=>'Sinop’u'],
 'Muğla'=>['da'=>'Muğla’da','a'=>'Muğla’ya','dan'=>'Muğla’dan','in'=>'Muğla’nın','i'=>'Muğla’yı'],
 'İzmir'=>['da'=>'İzmir’de','a'=>'İzmir’e','dan'=>'İzmir’den','in'=>'İzmir’in','i'=>'İzmir’i'],
 'Bartın'=>['da'=>'Bartın’da','a'=>'Bartın’a','dan'=>'Bartın’dan','in'=>'Bartın’ın','i'=>'Bartın’ı'],
 'Konya'=>['da'=>'Konya’da','a'=>'Konya’ya'],
 'Çanakkale'=>['da'=>'Çanakkale’de','a'=>'Çanakkale’ye'],
 'Nevşehir'=>['da'=>'Nevşehir’de','a'=>'Nevşehir’e'],
 'Kahramanmaraş'=>['da'=>'Kahramanmaraş’ta','a'=>'Kahramanmaraş’a'],
 'Afyonkarahisar'=>['da'=>'Afyonkarahisar’da'],
 'Şırnak'=>['da'=>'Şırnak’ta'],
 'Hakkâri'=>['da'=>'Hakkâri’de'],
 'Ağrı'=>['da'=>'Ağrı’da'],
 'Ordu'=>['da'=>'Ordu’da'],
 'Tekirdağ'=>['da'=>'Tekirdağ’da'],
 'Kocaeli'=>['da'=>'Kocaeli’de'],
 'Yalova'=>['da'=>'Yalova’da'],
 'Isparta'=>['da'=>'Isparta’da'],
 'Edirne'=>['da'=>'Edirne’de'],
 'Mardin'=>['da'=>'Mardin’de'],
 'Siirt'=>['da'=>'Siirt’te'],
 'Uşak'=>['da'=>'Uşak’ta'],
 'Van'=>['da'=>'Van’da'],
 'Kars'=>['da'=>'Kars’ta'],
 'Gümüşhane'=>['da'=>'Gümüşhane’de'],
 'Kilis'=>['da'=>'Kilis’te'],
 'Niğde'=>['da'=>'Niğde’de'],
];
foreach($exact as $name=>$cases){
  foreach($cases as $case=>$expected) check(hmt_tr_locative($name,$case)===$expected,$name.' '.$case.' = '.$expected);
}
$catalog=json_decode(file_get_contents('/workspace/plugins/hmt-central-registry/data/registry.json'),true)['provinces']??[];
check(count($catalog)===81,'81 province names available');
foreach($catalog as $slug=>$row){
  foreach(['tr','en'] as $lang){
    $name=(string)($row[$lang]??'');
    if($name==='') continue;
    foreach(['da','a','dan','in','i'] as $case){
      $value=hmt_tr_locative($name,$case);
      check($value!=='' && $value!==$name && strpos($value,'’')!==false,$slug.' '.$lang.' '.$case.' non-empty');
    }
  }
}
