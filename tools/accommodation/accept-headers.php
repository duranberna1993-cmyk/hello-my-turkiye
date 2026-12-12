<?php
if(PHP_SAPI!=='cli')exit;
function okStay($v,$s){if(!$v)throw new Exception($s);}
function headerStay($path){
 $d=new DOMDocument();okStay($d->loadHTMLFile($path,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING),'HTML');
 $x=new DOMXPath($d);
 $h=$x->query('//header[contains(@class,"hmt-dc-stay-hero")]');
 okStay($h->length===1,'hero');
 $img=$x->query('.//img',$h->item(0));
 okStay($img->length===1,'one img');
 return [$x,$img->item(0),$d->saveHTML($h->item(0))];
}
$w=getenv('W');
foreach(['tr','en'] as $lang){
 [$x,$i]=headerStay("$w/state/$lang.html");
 okStay($x->query('//link[@rel="canonical"]')->length===1,'canonical count');
 okStay($i->getAttribute('fetchpriority')==='high'&&$i->getAttribute('decoding')==='async'&&trim($i->getAttribute('alt'))!==''&&(int)$i->getAttribute('width')>0&&(int)$i->getAttribute('height')>0,'attributes');
 echo "$lang ".$i->getAttribute('width').'x'.$i->getAttribute('height').' '.$i->getAttribute('alt')."\n";
}
okStay(headerStay("$w/before.html")[2]===headerStay("$w/after.html")[2],'Bartin changed');
echo "Bartin same hero\n";
