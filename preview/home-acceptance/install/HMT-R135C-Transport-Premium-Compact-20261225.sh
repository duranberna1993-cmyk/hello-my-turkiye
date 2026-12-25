#!/usr/bin/env bash
set -euo pipefail
umask 077
[[ $# == 1 && ( $1 == --check || $1 == --apply ) ]] || exit 2
cd "$HOME/public_html"
P=/opt/cpanel/ea-php83/root/usr/bin/php
F=wp-content/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php
D=${F%/*}/data/provinces/duzce.json
[[ -x $P && -f $F && ! -L $F && -f $D && ! -L $D && $(realpath "$F") == "$(pwd -P)/$F" ]] || exit 3
exec 9< "$F"
flock -n 9 || exit 4
B=$(mktemp -d "$HOME/HMT-R135C.XXXXXXXX")
echo "R135C $B"
export B F D
sha256sum "$F" | tee "$B/source.sha256"
cp -p "$F" "$B/original.php"
cmp "$F" "$B/original.php"
"$P" -l "$F"
cat > "$B/methods" <<'METHODS135C'
    private static function compact_active($d){
        $s=self::scope();$cfg=get_option('hmt_transport_compact_layout_v1',[]);
        if(!$s||!is_array($cfg)||(!in_array('*',$cfg,true)&&!in_array($s['city'],$cfg,true)))return false;
        $expected=['nasil-gidilir','karayolu','otogar','havalimani','tren','sehirici','ilceler','taksi','kiralama','otopark','plaj','gezilecek','hizmet','liman','plan'];
        return is_array($d['sections']??null)&&array_column($d['sections'],'id')===$expected&&count($d['faqs']??[])===6;
    }
    private static function compact_t($tr,$en){return self::is_en()?$en:$tr;}
    private static function compact_art($i,$style=''){
        $en=self::is_en();$p=self::photo($i);$url=(string)($p[0]??'');$alt=(string)($p[$en?2:1]??'');$note='';
        $stock=[1=>'road',2=>'terminal',4=>'rail',5=>'bus'];
        if($url===''&&isset($stock[$i])){
            $f='assets/compact-transport/'.$stock[$i].'.webp';
            if(is_readable(plugin_dir_path(__FILE__).$f)){
                $url=plugins_url($f,__FILE__);$alt=self::compact_t('Temsilî ulaşım görseli','Illustrative transport image');$note=$alt;
            }
        }
        if($url==='')return '<div class="hmt135-art hmt135-art-empty '.esc_attr($style).'" aria-hidden="true"><span>✦</span></div>';
        return '<div class="hmt135-art '.esc_attr($style).'"><img src="'.esc_url($url).'" alt="'.esc_attr($alt).'" loading="lazy" decoding="async" width="560" height="315">'.($note!==''?'<small class="hmt135-caption">'.esc_html($note).'</small>':'').'</div>';
    }
    private static function compact_photo_for_place($r,$city){
        $ov=get_option('hmt_places_media_overrides',[]);$id=(int)($ov[$city][$r['id']??'']??$r['image_id']??0);
        if($id>0&&is_callable(['HMT_IP_Motion_City','public_image_attachment'])&&HMT_IP_Motion_City::public_image_attachment($id)){
            $u=wp_get_attachment_image_url($id,'medium_large');if($u)return $u;
        }
        $f=(string)($r['image_file']??'');
        if($f!==''&&basename($f)===$f&&preg_match('~^[a-zA-Z0-9_.-]+\.(?:webp|jpg|jpeg|png)$~iD',$f)){
           $path='modules/integrated-pilot/data/places/media/'.$city.'/'.$f;
           if(is_readable(WP_PLUGIN_DIR.'/hmt-central-core/'.$path))return plugins_url($path,WP_PLUGIN_DIR.'/hmt-central-core/hmt-central-core.php');
        }
        return '';
    }
    private static function compact_map($destination,$origin=''){
        $p=['api'=>1,'destination'=>$destination,'travelmode'=>'driving'];
        if($origin!=='')$p['origin']=$origin;
        return 'https://www.google.com/maps/dir/?'.http_build_query($p,'','&',PHP_QUERY_RFC3986);
    }
    private static function compact_partner($id){
        if(!is_callable(['HMT_Affiliate_Registry_125','records']))return $id==='bilet_legacy'?self::AFFILIATE:'';
        $rows=array_column(HMT_Affiliate_Registry_125::records(),null,'id');$r=$rows[$id]??[];
        return in_array($r['status']??'',['ready','legacy'],true)&&in_array(self::is_en()?'en':'tr',$r['languages']??[],true)?(string)($r['url']??''):($id==='bilet_legacy'?self::AFFILIATE:'');
    }
    private static function compact_partner_link($id,$label){
        $url=self::compact_partner($id);
        return $url!==''?'<a class="hmt135-cta" href="'.esc_url($url).'" target="_blank" rel="sponsored nofollow noopener">'.esc_html($label).' ↗</a>':'';
    }
    private static function compact_editorial($d){
        // Match the exact source paragraphs. Updated or unrelated profiles use their own copy.
        $data=json_decode(<<<'HMT135C_COPY'
{"bd88120c75d7f974b57a26cbe447ea56d77a738412cbe8147438497f14ea5c2c":{"intro":["Düzce’de otobüsten indikten sonra yolunuz nereye düşecek? Konuralp’teki kampüse gidiyorsanız şehir içi hatlara, Akçakoca’da kalacaksanız ilçe minibüslerine bakın. Sahildeki otelinize en yakın durağı öğrenin. Akçakoca merkezde inmek sizi her zaman plaja kadar götürmez.","Güzeldere Şelalesi’ne günübirlik gidecekseniz dönüşü de hesaba katın. Gölyaka’ya giden minibüsün nereden kalktığını ve ilçeden şelaleye nasıl devam edeceğinizi ayrı ayrı sorun."],"body":[["İstanbul ile Ankara arasındaki Düzce’ye şehirlerarası otobüsle veya kendi aracınızla doğrudan ulaşabilirsiniz. Uçak ya da tren biletini almadan önce iniş saatinizi Düzce’ye devam edecek aracın kalkış saatiyle karşılaştırın."],["O-4’te Düzce çıkışını kullanın. D100’den geliyorsanız merkez tabelalarını izleyin. Otoyol ücretleri ve yol çalışmaları için Karayollarının güncel bilgilerine bakın."],["Bilet alırken otobüsün Darıcı Mahallesi’ndeki terminale uğradığından emin olun. İlçeye devam edecekseniz minibüsün terminalden mi, merkezdeki başka bir duraktan mı kalktığını danışmaya sorun.","Terminal danışma telefonu 0380 523 22 45."],["Düzce’de tarifeli yolcu uçuşu yok. Batıdan gelirken Sabiha Gökçen’i, doğudan gelirken Esenboğa’yı değerlendirebilirsiniz. Uçuş gününüze uygunsa Zonguldak Çaycuma da bir seçenek.","Havalimanından doğrudan servis bulacağınızı varsaymayın. Otobüsle devam edecekseniz havalimanı ile otogar arasındaki yolculuğa da zaman ayırın."],["Düzce’ye doğrudan yolcu treni çalışmıyor. TCDD e-Bilet’te seçtiğiniz trenin Sakarya’daki Arifiye İstasyonu’nda durup durmadığına bakın. Düzce otobüsünün kalkış noktası istasyondan farklı olabilir."],["Otogar, merkez veya üniversite yönünde yolculuk ederken Düzce Ulaşım’ın hareket saatlerinde hattın gidiş yönüne bakın. Kent Kart bakiyeniz yetersizse çevrim içi yükleme yapabilir ya da yakınınızdaki dolum noktasını bulabilirsiniz.","Hat ve durak bilgisi için 0532 170 76 81’i arayabilirsiniz."],["Konuralp ve Beyköy merkez ilçeye bağlı. Batıda Cumayeri ve Gümüşova, kuzeybatıda Çilimli, güneybatıda Gölyaka yer alıyor. Kaynaşlı doğuda, Yığılca kuzeydoğuda, Akçakoca ise kuzeyde, deniz kıyısında.","Tablodaki mesafeler il merkezinden başlıyor. Dönüşte son minibüsün hangi duraktan kalktığını inerken öğrenin."],["Otogarda sizi karşılayacak sürücüye hangi çıkışta bekleyeceğinizi söyleyin. İlçe dışına gidecekseniz tam adresi verip ücretin nasıl hesaplanacağını yola çıkmadan sorun."],["Yayla ve şelale gezilerini aynı güne sığdırmak istiyorsanız teslim ve iade saatlerine bakın. Yaş ve ehliyet koşullarının yanı sıra depozitoyu, sigortayı ve kilometre sınırını öğrenin. Aracı başka bir yerde bırakmak ek ücrete tabi olabilir."],["Çarşı ile Anıtpark arasını yürüyerek gezebilirsiniz. Konuralp’teki antik alanlarda ve Akçakoca’nın eski sokaklarında park yerinden girişe kadar olan mesafeyi de hesaba katın.","Tekerlekli sandalye veya çocuk arabasıyla yolculuk ediyorsanız hem aracın hem de ineceğiniz durağın erişime uygun olup olmadığını işletmeye sorun."],["Merkezden D655’i kuzeye doğru izleyerek Akçakoca’ya ulaşabilirsiniz. Çuhallı, Ceneviz Kalesi ve Edilli için aynı durakta inmeniz gerekmeyebilir. Yazın araçla gidiyorsanız sahile yakın park yerlerini önceden kontrol edin."],["Gölyaka yönünde Efteni Gölü ile Güzeldere Şelalesi’ni aynı güne ayırabilirsiniz. Konuralp Antik Kenti ve Samandere Şelalesi merkez ilçede. Rafting için Cumayeri’ndeki Melen’e, Topuk Yaylası için Kaynaşlı’ya, Sarıkaya Mağarası için Yığılca’ya yönelin.","Kırsal kesimde yolun son bölümünü aracınızla geçip geçemeyeceğinizi hareket etmeden öğrenin."],["Düzce Üniversitesi’nin ana kampüsü Konuralp’te. Randevu belgenizdeki hastane adını kontrol edin. Atatürk Devlet Hastanesi ile Düzce Üniversitesi Hastanesi farklı adreslerde.","Acil yardım için 112’yi arayın."],["Akçakoca Limanı’nda balıkçı teknelerini görebilirsiniz. Şehirlerarası yolcu feribotu için doğrulanmış bir tarife bulunmuyor. Gezi teknesine binmek istiyorsanız o gün denize çıkılıp çıkılmayacağını işletmeden öğrenin."],["Tek gününüz varsa sabahı çarşıya, öğleden sonrayı Konuralp’e ayırın. İkinci gün deniz için Akçakoca’yı ya da göl ve şelale için Gölyaka’yı seçin.","Üçüncü günü dönüş yönünüze göre planlayın. Batıya dönecekseniz Cumayeri, doğuya gidecekseniz Kaynaşlı yolunuza daha uygun olabilir. Yığılca’ya uğrayacaksanız mağaradan dönüş için ayrıca zaman bırakın."]]},"564cfc9e351b84875aaf7d8541ebba6b5910742ac51f974f4e70511786af1528":{"intro":["Where are you heading after you arrive in Düzce? For the university campus in Konuralp, look up the city bus route. For a stay on the Black Sea coast, check where the Akçakoca minibus leaves and which stop is closest to your hotel. The town centre may still be some distance from your beach.","For a day trip to Güzeldere Waterfall, check both legs of the return journey. You’ll need a way back to Gölyaka in time for the last minibus to Düzce."],"body":[["Düzce lies on the Istanbul–Ankara corridor. You can drive or take a direct intercity coach. If you fly or take the train, check your onward connection before booking."],["Take the Düzce exit from the O-4 motorway or follow signs for the centre on the D100. Check the highways authority’s website for tolls and roadworks."],["Check that your coach calls at the terminal in Darıcı. If you’re changing to a district minibus, ask whether it leaves from the terminal or from a stop in town.","Terminal enquiries +90 380 523 22 45."],["Düzce has no scheduled passenger flights. Consider Istanbul Sabiha Gökçen from the west or Ankara Esenboğa from the east. Zonguldak Çaycuma may also suit your dates.","Check whether a direct shuttle runs. If you’re taking a coach, allow time to get from the airport to the coach station."],["There’s no direct passenger train to Düzce. Use TCDD e-Ticket to check that your train stops at Arifiye in Sakarya. Your onward coach may leave from a different location."],["Check the direction of travel on the Düzce Ulaşım timetable for the terminal, city centre or university. You can top up your Kent Kart online or find a nearby sales point.","For routes and stops, call +90 532 170 76 81."],["Konuralp and Beyköy are in the central district. Cumayeri and Gümüşova lie west of town, Çilimli to the northwest and Gölyaka to the southwest. Kaynaşlı lies east, Yığılca northeast and Akçakoca north on the coast.","Distances start in central Düzce. When you get off, ask where to catch the last minibus back."],["Tell your driver which terminal exit you’ll be waiting at. For a trip outside town, give the full destination address and ask how the fare will be calculated."],["For a day in the highlands, check collection and return times alongside age and licence requirements. Ask about the deposit, insurance, mileage allowance and any one-way fee."],["You can walk between the bazaar and Anıtpark. In historic Akçakoca and at Konuralp’s archaeological sites, check how far the entrance is from the car park.","If you use a wheelchair or pushchair, ask the operator about access to both the vehicle and the stop where you’ll get off."],["Follow the D655 north to Akçakoca. Check the stop for Çuhallı, Genoese Castle or Edilli before boarding. If you’re driving in summer, check parking near your chosen beach."],["Combine Lake Efteni and Güzeldere Waterfall on the Gölyaka road. Ancient Konuralp and Samandere Waterfall are in the central district. Head to Cumayeri for rafting on the Melen, Kaynaşlı for Topuk Plateau or Yığılca for Sarıkaya Cave.","Check vehicle access on the last stretch of rural roads."],["Düzce University’s main campus is in Konuralp. Check the hospital name on your appointment letter. Atatürk State Hospital and Düzce University Hospital are at different addresses.","For emergency assistance, call 112."],["Akçakoca is a fishing harbour. There’s no confirmed intercity passenger ferry timetable. For sightseeing boats, ask the operator whether conditions allow trips that day."],["With one day, spend the morning at the bazaar and the afternoon in Konuralp. On day two, choose between the coast at Akçakoca and the lake and waterfall near Gölyaka.","On day three, consider Cumayeri if you’re heading west or Kaynaşlı if you’re heading east. For Yığılca, leave time to return from the cave."]]}}
HMT135C_COPY
,true);
        $parts=[];foreach($d['sections'] as $section)$parts[]=implode("\n",$section['paras']);
        return $data[hash('sha256',implode("\n",$parts))]??[];
    }
    private static function compact_detail($paras){
        $h='<div class="hmt135-copy">';
        foreach($paras as $p)$h.='<p>'.esc_html($p).'</p>';
        return $h.'</div>';
    }
    private static function compact_card($d,$i,$img=null,$extra='',$title=''){
        $x=$d['sections'][$i];$marked=!in_array($i,[2,3,4],true);
        $motif=[0=>'compass',1=>'route',2=>'compass',3=>'sun',4=>'route',5=>'wave',6=>'compass',7=>'wave',8=>'sun',9=>'route',10=>'wave',11=>'compass',12=>'sun',13=>'wave',14=>'route'][$i];
        $h='<article '.($marked?'data-hmt-transport-section="yes" ':'').'class="hmt135-card" id="hmtz-'.esc_attr($x['id']).'" data-beach-motif="'.esc_attr($motif).'"><div class="hmt135-card-title"><span class="hmt135-seal" aria-hidden="true"></span><div><small class="hmt-beach-kicker">'.esc_html($x['tag']).'</small><h3>'.esc_html($title!==''?$title:$x['title']).'</h3></div></div>';
        if($img!==null)$h.=self::compact_art($img);
        $links=$x['links'];
        if($i===6||$i===11){
            if($i===6){$districts=array_map('sanitize_title',(array)(self::scope()['province']['districts']??[]));$links=array_values(array_filter($links,static function($r)use($districts){return !in_array(sanitize_title((string)($r[0]??'')),$districts,true)&&!str_contains((string)($r[0]??''),'2019');}));}
            else $links=[];
        }
        $copy=self::compact_detail($d['editorial']['body'][$i]??$x['paras']);
        if($i===2||$i===14)$links=array_filter($links,static fn($r)=>($r[1]??'')!==self::AFFILIATE);
        $h.='<div class="hmt135-card-content">'.$extra.$copy.($links?'<div class="hmt135-actions">'.self::links($links).'</div>':'').'</div></article>';
        return $h;
    }
    private static function compact_km($text,$label){
        $pattern='~(?<![\p{L}])'.preg_quote($label,'~').'\s+([0-9]{1,4}(?:[.,][0-9]+)?)\s*km\b~iu';
        return preg_match($pattern,$text,$m)?$m[1].' km':'';
    }
    private static function compact_roads($d){
        $s=self::scope();$city=self::name();$en=self::is_en();$text=implode(' ',(array)$d['sections'][1]['paras']);$rows=[];
        $facts=$d['facts'][1]??[];
        foreach($facts as $key=>$value)if(is_string($key)&&is_string($value)&&preg_match('/^[0-9]{1,4}(?:[.,][0-9]+)?\s*km$/iD',$value))$rows[$key]=$value;
        if(preg_match_all('~(?:^|[:,;]\s*)([\p{Lu}][\p{L}\s\'-]{0,35}?)\s+([0-9]{1,4}(?:[.,][0-9]+)?)\s*km\b~u',$text,$m,PREG_SET_ORDER))foreach($m as $v){$k=trim($v[1]);if($k!==''&&!isset($rows[$k]))$rows[$k]=$v[2].' km';}
        $h='<div class="hmt135-table-wrap"><table class="hmt135-table"><thead><tr><th>'.esc_html(self::compact_t('Kalkış şehri','Departure city')).'</th><th>'.esc_html(self::compact_t('Mesafe','Distance')).'</th><th>'.esc_html(self::compact_t('Güncel rota / süre','Live route / time')).'</th></tr></thead><tbody>';
        if(!$rows){foreach(['İstanbul','Ankara','İzmir'] as $name)$rows[$name]='';}
        foreach(array_slice($rows,0,8,true) as $name=>$km){if(sanitize_title($name)===sanitize_title($city))continue;$h.='<tr><td>'.esc_html($name).'</td><td>'.esc_html($km!==''?$km:'—').'</td><td><a href="'.esc_url(self::compact_map($city.', Türkiye',$name.', Türkiye')).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::compact_t('Rotayı gör','View route')).' ↗</a></td></tr>';}
        return $h.'</tbody></table></div><p class="hmt135-note">'.esc_html(self::compact_t('İl Kültür ve Turizm Müdürlüğünün verdiği yaklaşık mesafeler şehir merkezine kadardır.','Approximate distances to the city centre are from the provincial tourism directorate.')).'</p>';
    }
    private static function compact_districts($d){
        $s=self::scope();$city=self::name();$text=implode(' ',(array)$d['sections'][6]['paras']);
        $h='<div class="hmt135-table-wrap"><table class="hmt135-table"><thead><tr><th>'.esc_html(self::compact_t('İlçe','District')).'</th><th>'.esc_html(self::compact_t('Yaklaşık mesafe','Approx. distance')).'</th><th>'.esc_html(self::compact_t('Yol tarifi','Directions')).'</th></tr></thead><tbody>';
        foreach((array)($s['province']['districts']??[]) as $district){
            if(!is_string($district)||$district==='')continue;$km=self::compact_km($text,$district);
            $h.='<tr><td>'.esc_html($district).'</td><td>'.esc_html($district==='Merkez'?self::compact_t('Merkez','Centre'):($km!==''?$km:'—')).'</td><td><a href="'.esc_url(self::compact_map($district.', '.$city.', Türkiye',$city.', Türkiye')).'" target="_blank" rel="noopener noreferrer">'.esc_html(self::compact_t('Yol tarifi','Directions')).' ↗</a></td></tr>';
        }
        return $h.'</tbody></table></div>';
    }
    private static function compact_places($d){
        $s=self::scope();$city=$s['city'];$name=self::name();$h='';$used=[];$byDistrict=[];$other=[];
        if(!function_exists('hmt_places_shared_data'))return '';
        $p=hmt_places_shared_data($city);$records=(array)($p['records']??[]);
        $districts=array_values(array_filter((array)($s['province']['districts']??[]),'is_string'));
        $limit=max(4,min(20,count($districts)));$keywords=[];
        foreach((array)$d['sections'][11]['links'] as $link){$k=sanitize_title((string)($link[0]??''));if(strlen($k)>=4)$keywords[]=$k;}
        foreach($records as $r){
            $id=(string)($r['id']??'');$title=(string)($r['name']??'');if(!$id||!$title)continue;
            
            $district=(string)($r['district']??'');$slug=sanitize_title($district);$key=sanitize_title($title);$score=0;
            foreach($keywords as $k)if(str_contains($key,$k)||str_contains($k,$key)){$score=1;break;}
            $row=['r'=>$r,'id'=>$id,'title'=>$title,'district'=>$district,'score'=>$score];
            if($slug!=='')$byDistrict[$slug][]=$row;
            $other[]=$row;
        }
        $pick=[];$attempts=0;$checked=[];foreach($districts as $district){
            $set=$byDistrict[sanitize_title($district)]??[];
            if(!$set)continue;usort($set,static fn($a,$b)=>$b['score']<=>$a['score']);
            foreach($set as $r){if(isset($checked[$r['id']])||$attempts>=24)continue;$checked[$r['id']]=true;$attempts++;$u=self::compact_photo_for_place($r['r'],$city);if(!$u)continue;$r['url']=$u;$used[$r['id']]=true;$pick[]=$r;break;}
            if(count($pick)>=$limit)break;
        }
        usort($other,static fn($a,$b)=>$b['score']<=>$a['score']);
        foreach($other as $r){if(count($pick)>=$limit)break;if(isset($checked[$r['id']])||$attempts>=24)continue;$checked[$r['id']]=true;$attempts++;$u=self::compact_photo_for_place($r['r'],$city);if(!$u)continue;$r['url']=$u;$used[$r['id']]=true;$pick[]=$r;}
        foreach($pick as $v){$r=$v['r'];$title=$v['title'];$label=self::is_en()?((string)($r['name_en']??$title)):$title;if($label==='')$label=$title;
            $h.='<a class="hmt135-mini-place" href="'.esc_url(self::compact_map($title.', '.$name.', Türkiye',$name.', Türkiye')).'" target="_blank" rel="noopener noreferrer"><img src="'.esc_url($v['url']).'" alt="'.esc_attr($label).'" loading="lazy" decoding="async"><span class="hmt135-mini-copy"><strong>'.esc_html($label).'</strong><small>'.esc_html($v['district']).'</small><small class="hmt135-mini-route">'.esc_html(self::compact_t('Yol tarifi','Directions')).' ↗</small></span></a>';
        }
        return $h!==''?'<div class="hmt135-mini-grid">'.$h.'</div>':'';
    }
    private static function compact_cleanup($html){
        if(strpos($html,'hmt135-layout')===false)return $html;
        // The compact route table and tracked partner strip already provide these two sections.
        foreach([['id="hmtip-district-guide"','hmtmotion__district-guide'],['class="hmt-travel127"','data-hmt-travel127=']] as $tokens){
            $b=self::extract_tag($html,'section',$tokens);
            if(is_string($b)&&$b!==''&&substr_count($html,$b)===1)$html=str_replace($b,'',$html);
        }
        return $html;
    }
    private static function compact_css(){
        return <<<'HMT135CSS'
<style>
.hmt135-layout,.hmt135-intro{--hmt135-bordo:#A3263A;--hmt135-gold:#c39b5d;--hmt135-line:#ead3c9;--hmt135-cream:#fff8f4;color:inherit;font-family:inherit}
.hmt135-layout *,.hmt135-intro *{box-sizing:border-box}
.hmt135-intro .hmt135-nav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:10px 0 14px}
.hmt135-intro .hmt135-nav-card{display:block;position:relative;min-width:0;text-decoration:none!important;overflow:hidden;background:#fff8f4;border-radius:12px;border:1px solid var(--hmt135-line);color:var(--hmt135-bordo);box-shadow:0 3px 8px #571f1b13}
.hmt135-intro .hmt135-nav-card .hmt135-art{aspect-ratio:2.15;min-height:110px}
.hmt135-intro .hmt135-nav-copy{display:flex;gap:12px;align-items:center;padding:10px 12px;background:linear-gradient(110deg,#fffdf9,#f9e5dd)}
.hmt135-intro .hmt135-nav-copy strong{display:block;line-height:1.16;font-size:clamp(17px,1.8vw,24px);font-family:inherit}
.hmt135-intro .hmt135-nav-copy small{display:block;color:#604548;font-size:12px;line-height:1.4}
.hmt135-intro .hmt135-nav-icon{display:grid;place-items:center;min-width:47px;height:47px;border:2px solid var(--hmt135-gold);border-radius:50%;background:var(--hmt135-bordo);color:white;font-size:23px}
.hmt135-layout .hmt135-rows{display:grid;gap:14px;margin:12px 0}
.hmt135-layout .hmt135-row{display:grid;gap:13px;align-items:stretch}
.hmt135-layout .hmt135-two{grid-template-columns:repeat(2,minmax(0,1fr))}
.hmt135-layout .hmt135-three{grid-template-columns:repeat(3,minmax(0,1fr))}
.hmt135-layout .hmt135-card{min-width:0;background:#fffdfb;border:1px solid var(--hmt135-line);border-radius:12px;overflow:hidden;box-shadow:0 3px 9px #571f1b13;scroll-margin-top:110px}
.hmt135-layout .hmt135-card-title{display:flex;gap:8px;align-items:center;padding:11px 13px;background:linear-gradient(110deg,#fff9f5,#f9e9e2);border-bottom:1px solid var(--hmt135-line);color:var(--hmt135-bordo)}
.hmt135-layout .hmt135-card-title h3{margin:2px 0 0!important;font-family:inherit!important;font-size:clamp(17px,1.8vw,23px)!important;line-height:1.23;color:var(--hmt135-bordo)}
.hmt135-layout .hmt135-seal{width:28px;height:28px;border:1px solid var(--hmt135-gold);color:var(--hmt135-gold);border-radius:9px;flex:none;display:grid;place-items:center}
.hmt135-layout .hmt135-seal:after{content:"✦";font-size:20px}
.hmt135-layout .hmt135-card-content{padding:11px 13px}
.hmt135-layout .hmt135-card-content p{font-family:inherit;margin:8px 0;font-size:clamp(14px,1.2vw,16px);line-height:1.5}
.hmt135-art{position:relative;aspect-ratio:2.05;overflow:hidden;background:#f6e8e1}
.hmt135-art img{width:100%;height:100%;max-width:none;object-fit:cover;display:block;margin:0}
.hmt135-caption{position:absolute;bottom:5px;right:5px;border-radius:4px;background:#fff8f1ed;padding:3px 6px;color:#71343d;font:600 10px/1.3 system-ui,sans-serif}
.hmt135-art-empty{display:grid;place-items:center;min-height:90px;background:radial-gradient(ellipse at center,#fff7ee,#f4e2d8);color:#ae8544;font-size:32px}
.hmt135-layout .hmt135-table-wrap{overflow-x:auto;border:1px solid var(--hmt135-line);border-radius:8px;margin-bottom:8px}
.hmt135-layout .hmt135-table{border:0;margin:0;width:100%;border-spacing:0;background:#fffaf6;font-size:14px;line-height:1.4}
.hmt135-layout .hmt135-table th{background:var(--hmt135-bordo);color:white;font-weight:700;padding:7px 8px;text-align:left}
.hmt135-layout .hmt135-table td{padding:7px 8px;border:0;border-bottom:1px solid var(--hmt135-line);white-space:normal}
.hmt135-layout .hmt135-table tr:nth-child(even){background:#fdf1ea}.hmt135-layout .hmt135-table a{color:var(--hmt135-bordo);font-weight:700;text-decoration:none}
.hmt135-layout .hmt135-note{font-size:12px!important;color:#75575a}
.hmt135-layout .hmt135-more{margin-top:7px;border-top:1px solid var(--hmt135-line);padding-top:5px}
.hmt135-layout .hmt135-more summary{cursor:pointer;color:var(--hmt135-bordo);font-weight:700;font-size:13px}
.hmt135-layout .hmt135-actions{display:flex;flex-wrap:wrap;gap:7px;margin-top:9px}
.hmt135-layout .hmt135-actions a,.hmt135-layout .hmt135-cta{display:inline-flex;align-items:center;justify-content:center;line-height:1.35;text-align:center;font-size:12px;padding:8px 10px;min-height:36px;background:var(--hmt135-bordo);color:#fff!important;text-decoration:none!important;border-radius:7px;border:1px solid var(--hmt135-gold);font-weight:700}
.hmt135-layout .hmt135-quick{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;background:#f8ebe5;border-radius:12px;padding:11px}
.hmt135-layout .hmt135-quick a{display:flex;align-items:center;flex-direction:column;gap:4px;background:#fff9f5;border:1px solid var(--hmt135-line);border-radius:9px;text-align:center;padding:10px;text-decoration:none!important;color:var(--hmt135-bordo);font-weight:700}
.hmt135-layout .hmt135-quick a span{font-size:25px;line-height:1}
.hmt135-layout .hmt135-mini-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:8px 0}
.hmt135-layout .hmt135-mini-place{text-decoration:none!important;display:flex;flex-direction:column;border:1px solid var(--hmt135-line);background:#fff8f4;border-radius:7px;overflow:hidden;color:var(--hmt135-bordo);text-align:center}
.hmt135-layout .hmt135-mini-place img,.hmt135-layout .hmt135-mini-place .hmt135-art-empty{width:100%;aspect-ratio:1.55;object-fit:cover;height:auto;min-height:0}
.hmt135-layout .hmt135-mini-place strong{font-size:clamp(12px,1.25vw,16px);line-height:1.25;padding:5px 5px 2px}
.hmt135-layout .hmt135-mini-place small{font-size:11px;padding:0 4px 7px}
.hmt135-layout .hmt135-partners{background:linear-gradient(120deg,#faeae1,#f4ded7);border-radius:12px;border:1px solid var(--hmt135-line);padding:12px}
.hmt135-layout .hmt135-booking{margin:8px 0}.hmt135-layout .hmt135-booking summary{cursor:pointer;color:var(--hmt135-bordo);font-weight:700;padding:8px}
.hmt135-layout .hmt-beach-heading{margin:15px 0 9px}
.hmt135-layout .hmt-beach-heading h2{font-size:clamp(22px,2.6vw,31px);line-height:1.2}
.hmt135-layout a:focus-visible,.hmt135-intro a:focus-visible,.hmt135-layout summary:focus-visible{outline:2px solid #926331;outline-offset:3px}
@media(max-width:900px){.hmt135-layout .hmt135-three{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-intro .hmt135-nav-copy{gap:6px;padding:8px}.hmt135-intro .hmt135-nav-icon{min-width:34px;height:34px;font-size:17px}}
@media(max-width:600px){.hmt135-intro .hmt135-nav,.hmt135-layout .hmt135-two,.hmt135-layout .hmt135-three{grid-template-columns:minmax(0,1fr)}.hmt135-layout .hmt135-quick{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-layout .hmt135-mini-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hmt135-intro .hmt135-nav-card .hmt135-art{aspect-ratio:2.5}.hmt135-layout .hmt135-card-title h3{font-size:19px!important}}

/* R135B: typography, spacing and HMT palette, only on the compact transport view. */
.hmt135-intro .hmt135-nav-copy{padding:13px 16px;gap:13px;align-items:center}
.hmt135-intro .hmt135-nav-copy strong{font-size:clamp(17px,1.65vw,23px);line-height:1.32;letter-spacing:0}
.hmt135-intro .hmt135-nav-copy small{font-size:clamp(12px,1.05vw,15px);line-height:1.55;margin-top:5px;color:#5e4a46}
.hmt135-intro .hmt-beach-lead{font-size:clamp(14px,1.2vw,16px)!important;line-height:1.7!important;margin:15px 0 18px!important;max-width:100%;color:#4e4141}
.hmt135-intro{padding-bottom:0!important;margin-bottom:18px!important}
.hmt135-layout .hmt135-rows{gap:20px}
.hmt135-layout .hmt135-row{gap:16px}
.hmt135-layout .hmt135-card{display:flex;flex-direction:column}
.hmt135-layout .hmt135-card-title{padding:15px 16px;gap:12px;min-height:70px}
.hmt135-layout .hmt135-card-title h3{font-size:clamp(17px,1.55vw,22px)!important;line-height:1.38!important;font-weight:700;overflow-wrap:anywhere}
.hmt135-layout .hmt135-card-title .hmt-beach-kicker{display:block;font-size:11px!important;letter-spacing:.065em;line-height:1.4;margin:0 0 4px;color:#A3263A}
.hmt135-layout .hmt135-card-content{padding:18px 18px 20px;flex:1;min-width:0}
.hmt135-layout .hmt135-card-content p{font-size:clamp(14px,1.12vw,16px)!important;line-height:1.72!important;margin:0 0 12px!important;color:#443833;overflow-wrap:anywhere}
.hmt135-layout .hmt135-copy{margin:14px 0 10px}
.hmt135-layout .hmt135-card-content>.hmt135-copy:first-child{margin-top:0}
.hmt135-layout .hmt135-card-content .hmt-beach-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0 0 12px}
.hmt135-layout .hmt135-card-content .hmt-beach-fact{display:flex;flex-direction:column;gap:4px;min-width:0;padding:10px 11px;border-radius:8px;line-height:1.45;overflow-wrap:anywhere}
.hmt135-layout .hmt135-card-content .hmt-beach-fact strong,.hmt135-layout .hmt135-card-content .hmt-beach-fact span{white-space:normal;line-height:1.5;overflow-wrap:anywhere}
.hmt135-layout .hmt135-actions{margin-top:13px;gap:8px}
.hmt135-layout .hmt135-actions a,.hmt135-layout .hmt135-cta{font-size:13px;padding:9px 12px;min-height:38px;background:#A3263A!important;border-color:#A3263A!important;line-height:1.45}
.hmt135-layout .hmt135-more{margin:12px 0 4px;padding:10px 0;border-top:1px solid #ead3c9}
.hmt135-layout .hmt135-more summary{font-size:14px;line-height:1.55}
.hmt135-layout .hmt135-more[open] summary{margin-bottom:10px}
.hmt135-layout .hmt135-table-wrap{margin:0}
.hmt135-layout .hmt135-table th{background:#A3263A!important;color:white!important;padding:12px}
.hmt135-layout .hmt135-table td{padding:12px;line-height:1.5}
.hmt135-layout .hmt135-table a{color:#A3263A!important}
.hmt135-layout .hmt135-mini-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0;align-items:stretch}
.hmt135-layout .hmt135-mini-place{display:grid;grid-template-columns:minmax(65px,37%) minmax(0,1fr);text-align:left;align-items:stretch;min-height:96px;border-radius:9px}
.hmt135-layout .hmt135-mini-place img{width:100%;height:100%;min-height:96px;aspect-ratio:auto;object-fit:cover}
.hmt135-layout .hmt135-mini-copy{display:flex;flex-direction:column;justify-content:center;padding:8px 9px;min-width:0;gap:3px}
.hmt135-layout .hmt135-mini-copy strong{font-size:clamp(12px,1.05vw,15px);line-height:1.35;padding:0;color:#A3263A;overflow-wrap:anywhere}
.hmt135-layout .hmt135-mini-copy small{font-size:11px;padding:0;color:#66504b}
.hmt135-layout .hmt135-mini-copy .hmt135-mini-route{color:#A3263A;font-weight:700}
.hmt135-layout .hmtfood__filter-row{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:9px!important;align-items:start!important;padding:12px 0!important}
.hmt135-layout .hmtfood__filter-row>strong{font-size:15px!important;color:#A3263A}
.hmt135-layout .hmtfood__pills{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(105px,1fr))!important;gap:8px!important;width:100%}
.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}
.hmt135-layout .hmtfood__pills button{font-size:14px!important;line-height:1.45!important;min-height:38px;border-radius:8px!important;padding:8px 6px!important;margin:0!important;white-space:normal!important;overflow-wrap:anywhere;color:#A3263A!important;background:#fff8f4!important;border-color:#ead3c9!important}
.hmt135-layout .hmtfood__pills button.is-active,.hmt135-layout .hmtfood__pills button[aria-pressed="true"]{background:#A3263A!important;border-color:#A3263A!important;color:#fff!important}
.hmt135-layout .hmtfood__section-head h2{font-size:clamp(21px,2vw,29px)!important;color:#A3263A!important}
.hmt135-layout .hmtfood__card-body{padding:14px 15px!important}
.hmt135-layout .hmtfood__card-body h3{font-size:clamp(17px,1.45vw,21px)!important;line-height:1.4!important;color:#A3263A!important}
.hmt135-layout .hmtfood__card-body>*{margin-top:7px!important;margin-bottom:7px!important}
.hmt135-layout .hmt-beach-heading h2{color:#A3263A!important;line-height:1.3!important}
.hmt135-layout .hmt135-nav-icon,.hmt135-intro .hmt135-nav-icon{background:#A3263A!important}
body:has(.hmt135-layout) .hmt-transport-hero .hmtmotion__button{background:#A3263A!important;border-color:#A3263A!important;color:#fff!important}
body:has(.hmt135-layout) .hmt-transport-hero .hmt-beach-kicker{background:#A3263A!important;color:#fff!important}
@media(min-width:1400px){.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(9,minmax(0,1fr))!important}}
@media(max-width:1050px){.hmt135-layout .hmt135-mini-grid{grid-template-columns:1fr}.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:600px){.hmt135-layout .hmt135-card-content{padding:14px}.hmt135-layout .hmt135-mini-grid{grid-template-columns:1fr}.hmt135-layout .hmtfood__pills[data-group="district"]{grid-template-columns:repeat(3,minmax(0,1fr))!important}.hmt135-layout .hmt135-table td,.hmt135-layout .hmt135-table th{padding:9px 6px;font-size:13px}.hmt135-intro .hmt135-nav-copy{padding:11px}.hmt135-layout .hmt135-card-title{padding:12px;min-height:auto}}

.hmt135-intro.hmt-dc-beaches--intro,.hmt135-layout.hmt-dc-beaches--guide{margin-block:12px!important}
.hmt135-intro .hmt135-nav,.hmt135-layout .hmt135-row,.hmt135-layout .hmt135-rows,.hmt135-layout .hmt135-mini-grid{gap:9px!important;margin-block:0!important}
.hmt135-layout .hmt135-rows>*,.hmt135-layout .hmt135-row>*{min-width:0;margin-block:0!important}
.hmt135-layout .hmt-beach-heading{margin:12px auto 6px!important}
.hmt135-intro .hmt135-nav-copy small{font-size:14px!important;line-height:1.55!important;margin-top:4px}
.hmt135-intro .hmt135-nav-copy{padding:13px!important;align-items:flex-start}
.hmt135-intro .hmt135-nav-copy>span:last-child{min-width:0;overflow-wrap:anywhere}
.hmt135-intro .hmt135-story,.hmt135-layout .hmt-transport-businesses>.hmt-beach-lead{background:#fffaf6;border-inline-start:4px solid #A3263A;border-radius:8px;padding:clamp(14px,2vw,22px)!important;margin:10px 0!important;max-width:none!important;text-align:left!important}
.hmt135-intro .hmt135-story p,.hmt135-layout .hmt135-card-content .hmt135-copy p{font-size:16px!important;line-height:1.72!important;text-align:left!important;margin:0 auto!important;max-width:84ch;color:#463537}
.hmt135-intro .hmt135-story p+p,.hmt135-layout .hmt135-card-content .hmt135-copy p+p{margin-top:.7em!important}
.hmt135-layout .hmt135-card-content .hmt135-copy{margin:10px 0!important}
.hmt135-layout .hmt135-table :is(td,th){padding:8px!important;overflow-wrap:anywhere}
.hmt135-layout .hmt135-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:4px 0 14px}
.hmt135-layout .hmt135-choices label{display:grid;gap:5px;min-width:0;font:inherit;color:#A3263A;font-weight:700}
.hmt135-layout .hmt135-choices select{appearance:auto!important;background:#fff!important;border:1px solid #A3263A!important;color:#472933!important;font:inherit!important;font-size:16px!important;width:100%!important;min-width:0;height:48px!important;padding:6px 12px!important;border-radius:8px;cursor:pointer}
.hmt135-layout .hmt135-choices select:focus-visible{outline:3px solid #A3263A;outline-offset:2px}
.hmt135-layout .hmtfood .hmtfood__filter-row[hidden],.hmt135-layout .hmtfood .hmtfood__card[hidden]{display:none!important}
@media(max-width:640px){.hmt135-layout .hmt135-choices,.hmt135-intro .hmt135-nav{grid-template-columns:minmax(0,1fr)!important}}
</style>
<script>
(function(){
function init(){
 document.querySelectorAll('.hmt135-layout .hmt-transport-business-original').forEach(function(root){
  if(root.querySelector('.hmt135-choices'))return;
  var en=root.closest('.hmt135-layout').lang==='en',box=document.createElement('div'),rows=[],sync=[];
  box.className='hmt135-choices';
  for(const key of ['food','district']){
   const group=root.querySelector('.hmtfood__pills[data-group="'+key+'"]');
   if(!group)return;
   const row=group.closest('.hmtfood__filter-row'),buttons=Array.from(group.querySelectorAll('button[data-filter]'));
   if(!row||!buttons.length||!group.querySelector('[aria-pressed="true"]'))return;
   const label=document.createElement('label'),select=document.createElement('select');
   label.textContent=key==='food'?(en?'Service':'Hizmet'):(en?'District':'İlçe');
   buttons.forEach(function(b){
    const title=b.dataset.filter==='all'?(key==='food'?(en?'All services':'Tüm hizmetler'):(en?'All districts':'Tüm ilçeler')):b.textContent.trim();
    select.add(new Option(title,b.dataset.filter));
   });
   sync.push(function(){const active=buttons.find(b=>b.getAttribute('aria-pressed')==='true');if(active)select.value=active.dataset.filter;});
   select.addEventListener('change',function(){buttons[select.selectedIndex].click();});
   label.appendChild(select);box.appendChild(label);rows.push(row);
  }
  const update=()=>sync.forEach(fn=>fn());
  update();
  const watch=new MutationObserver(update);
  rows.forEach(row=>watch.observe(row,{subtree:true,attributes:true,attributeFilter:['aria-pressed']}));
  const count=root.querySelector('.hmtfood__result-count');if(count)count.setAttribute('aria-live','polite');
  root.prepend(box);rows.forEach(row=>row.hidden=true);
 });
}
if(document.readyState==='complete')init();else window.addEventListener('load',init,{once:true});
})();
</script>
HMT135CSS;
    }
    private static function compact_intro($d){
        $en=self::is_en();$rows=[[1,'karayolu',self::compact_t('Şehre Nasıl Gidilir?','Getting Here'),self::compact_t('Otogar, karayolu, havayolu ve tren','Coach, road, air and rail'),'🚗'],[5,'sehirici',self::compact_t('Şehir İçi Ulaşım','Local Transport'),self::compact_t('Otobüs, minibüs, taksi ve kart','Bus, minibus, taxi and travel card'),'🚌'],[6,'ilceler',self::compact_t('İlçe Rotaları','District Routes'),self::compact_t('Güzergâh ve yol tarifleri','Routes and directions'),'⌖']];
        $h=self::compact_css().'<!-- hmt-transport-beaches-parity-v2 --><div class="hmt-dc-beaches hmt-dc-beaches--intro hmt-transport-parity hmt135-intro" id="hmtz-transport" lang="'.($en?'en':'tr').'"><div class="hmt135-nav">';
        foreach($rows as [$photo,$id,$title,$desc,$icon])$h.='<a class="hmt135-nav-card" href="#hmtz-'.esc_attr($id).'">'.self::compact_art($photo).'<div class="hmt135-nav-copy"><span class="hmt135-nav-icon" aria-hidden="true">'.esc_html($icon).'</span><span><strong>'.esc_html($title).'</strong><small>'.esc_html($desc).'</small></span></div></a>';
        $intro=self::compact_editorial($d)['intro']??[$d['intro']??''];
        return $h.'</div><div class="hmt135-story">'.self::compact_detail($intro).'</div></div>';
    }
    private static function compact_guide($d,$listing,$filters){
        $d['editorial']=self::compact_editorial($d);
        $seen=[];
        foreach($d['sections'] as $i=>$sec){
            if($i===11)continue;
            foreach($sec['links'] as $k=>$r){
                $url=$r[1]??'';
                if($url!==''&&isset($seen[$url]))unset($d['sections'][$i]['links'][$k]);
                $seen[$url]=true;
            }
        }
        $en=self::is_en();$city=self::name();$s=self::scope();$coastal=is_callable(['HMT_Registry','catalog'])?in_array($s['city'],(array)(HMT_Registry::catalog()['topic_routing_rules']['coastal_provinces']??[]),true):false;
        $h='<section class="hmtip__topicbody hmtmotion__topicbody hmt-dc-beaches hmt-dc-beaches--guide hmt-transport-parity hmt135-layout" id="hmtip-topic-guide" lang="'.($en?'en':'tr').'" aria-label="'.esc_attr($city.' '.self::compact_t('Ulaşım','Transport')).'"><div class="hmt135-rows">';
        $h.=self::heading(self::compact_t('Şehirlerarası ulaşım','Getting to '.$city.' from other cities'),self::compact_t('KARAYOLU · OTOGAR','ROAD · COACH TERMINAL'),'route');
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,1,null,self::compact_roads($d),self::compact_t('Karayolu mesafeleri','Road distances')).self::compact_card($d,2,2,'').'</div>';
        $h.=self::compact_card($d,0,null,'',self::compact_t('Doğrudan mı, aktarmalı mı?','Direct or connecting?'));
        $h.='<div class="hmt135-row hmt135-three">'.self::compact_card($d,3,3,).self::compact_card($d,4,4,).self::compact_card($d,13,$coastal?0:null).'</div>';
        $h.=self::heading(self::compact_t('Şehir İçi Ulaşım Seçenekleri','Getting Around'),self::compact_t('KENT İÇİ · AKTARMALAR','CITY TRANSPORT · TRANSFERS'),'wave');
        $h.='<div class="hmt135-row hmt135-three">'.self::compact_card($d,5,5).self::compact_card($d,7,7,'').self::compact_card($d,8,8,'').'</div>';
        $directory=self::existing_businesses($listing,$filters);
        $h.=preg_replace('~<p class="hmt-beach-lead">[^<]*</p>~u','',$directory,1);
        $h.=self::heading(self::compact_t('İlçelere ve Gezilecek Yerlere Ulaşım','Districts & Places to Visit'),self::compact_t('GÜZERGÂH · GEZİ NOKTALARI','ROUTES · SIGHTS'),'compass');
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,6,null,self::compact_districts($d),self::compact_t('İlçelere ulaşım','District connections')).self::compact_card($d,11,null,self::compact_places($d),self::compact_t('Gezilecek yerlere ulaşım','Getting to attractions')).'</div>';
        $h.='<div class="hmt135-row hmt135-two">'.self::compact_card($d,9).self::compact_card($d,10).self::compact_card($d,12).self::compact_card($d,14).'</div>';
        $h.='<div class="hmt135-partners">'.self::heading(self::compact_t('Seyahatinizi Planlayın','Plan Your Journey'),self::compact_t('SEYAHAT HİZMETLERİ','TRAVEL SERVICES'),'sun').'<div class="hmt135-quick">';
        $h.='<a href="'.esc_url(home_url($en?'/en/homepage/#hmt-home-travel':'/#hmt-home-travel')).'"><span aria-hidden="true">✈</span>'.esc_html(self::compact_t('Uçak Bileti','Flights')).'<small>Kiwi.com</small></a>';
        foreach([['bilet_legacy','🚌',self::compact_t('Otobüs Bileti','Bus Tickets'),'Bilet.com'],['localrent_turkiye','🚗',self::compact_t('Araç Kiralama','Car Rental'),'Localrent'],['kiwitaxi_turkiye','🚐',self::compact_t('Transfer Hizmeti','Transfers'),'Kiwitaxi']] as [$id,$icon,$label,$brand]){
            $url=self::compact_partner($id);if($url!=='')$h.='<a href="'.esc_url($url).'" rel="sponsored nofollow noopener" target="_blank"><span aria-hidden="true">'.esc_html($icon).'</span>'.esc_html($label).'<small>'.esc_html($brand).'</small></a>';
        }
        $h.='</div><p class="hmt135-note">'.esc_html(self::compact_t('İş ortaklığı bağlantılarından komisyon kazanabiliriz.','We may earn a commission from partner links.')).'</p><details class="hmt135-booking"><summary>'.esc_html(self::compact_t('Otobüs bileti arama formunu aç','Open coach ticket search')).'</summary>'.self::booking_form().'</details></div>';
        $h.='<section class="hmt-beach-faq">'.self::heading($d['faq_title']??self::compact_t('Merak Edilenler','Frequently Asked Questions'),self::compact_t('KISA SORULAR, NET YANITLAR','SHORT QUESTIONS, CLEAR ANSWERS'),'shell');
        foreach((array)$d['faqs'] as $f)$h.='<details><summary>'.esc_html($f[0]).'</summary><p>'.esc_html($f[1]).'</p></details>';
        $h.='</section><div class="hmt-beach-actions hmt-transport-related">';
        $related=$en?['places'=>'Places to Visit','beaches'=>'Coast & Nature','accommodation'=>'Accommodation','restaurants'=>'Restaurants','holiday_planner'=>'Trip Planner']:['places'=>'Gezilecek Yerler','beaches'=>'Deniz & Doğa','accommodation'=>'Konaklama','restaurants'=>'Restoranlar','holiday_planner'=>'Tatil Planlayıcı'];
        foreach($related as $key=>$label)$h.='<a class="hmt-beach-link-btn" href="'.esc_url(add_query_arg('hmt_konu',$key,get_permalink(self::page_id()))).'">'.esc_html($label).' ↗</a>';
        return $h.'</div></div></section>';
    }

METHODS135C
"$P" <<'BUILD135C'
<?php
$b=getenv('B');
$s=file_get_contents("$b/original.php");
$a='    private static function compact_active($d){';
$z='    private static function intro($d){';
$hook="public static function arrange_banners(\$html){\n        if(is_string(\$html)&&strpos(\$html,'hmt135-layout')!==false)\$html=self::compact_cleanup(\$html);";
foreach([$a,$z,$hook,'if(self::compact_active($d))return self::compact_intro($d);','if(self::compact_active($d))return self::compact_guide($d,$listing,$filters);'] as $t)if(substr_count($s,$t)!==1)exit(10);
$i=strpos($s,$a);$j=strpos($s,$z);
$m=file_get_contents("$b/methods");
if(hash('sha256',$m)!=='b400b731d4effe996dea30be0c408faf64a089f69033164366d84b8c1a3b80e0')exit(11);
$old=substr($s,$i,$j-$i);
if($old===$m){echo "R135C_ALREADY_INSTALLED\n";exit(12);}
if($j<=$i||hash('sha256',$old)!=='96edfb7ef62a33ea98c0df09275c8f1ffa14c57192980f88a1779f57b2551655'){echo "R135B2_SOURCE_MISMATCH\n";exit(13);}
$c=substr_replace($s,$m,$i,$j-$i);
if(substr_replace($c,$old,$i,strlen($m))!==$s||file_put_contents("$b/candidate.php",$c)!==strlen($c))exit(14);
BUILD135C
test135c(){
"$P" -l "$1"
TARGET="$1" "$P" <<'TEST135C'
<?php
define('ABSPATH',getcwd().'/');function add_filter(...$a){}function add_action(...$a){}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
require getenv('TARGET');
function run135c($method,...$args){return (new ReflectionMethod('HMT_Transport_Beach_Parity',$method))->invoke(null,...$args);}
$d=json_decode(file_get_contents(getenv('D')),true,512,JSON_THROW_ON_ERROR);
foreach(['tr','en'] as $lang){
 $p=$d[$lang];$e=run135c('compact_editorial',$p);
 if(count($e['body']??[])!==15||count($p['faqs'])!==6||count($e['intro'])!==2)exit(21);
 foreach($e['body'] as $paras)if(!$paras||substr_count(run135c('compact_detail',$paras),'<p>')!==count($paras))exit(22);
}
$base='<section class="hmt135-layout">ok</section>';
if(run135c('compact_cleanup',$base.'<section id="hmtip-district-guide" class="hmtmotion__district-guide">x</section><section class="hmt-travel127" data-hmt-travel127="x">y</section>')!==$base)exit(23);
if(!str_contains(run135c('compact_css'),'hmt135-choices'))exit(24);
echo "R135C_TR_EN_OK\n";
TEST135C
}
test135c "$B/candidate.php"
sha256sum -c "$B/source.sha256"
if [[ $1 == --check ]]; then echo R135C_CHECK_OK; exit 0; fi
T=$(mktemp "${F%/*}/.r135c.XXXXXXXX.php")
armed=0
finish135c(){
 local rc=$?
 trap - EXIT INT TERM HUP
 if ((armed)); then
  if cmp -s "$F" "$B/candidate.php"; then
   cp -p "$B/original.php" "$T" && mv -f "$T" "$F" && sha256sum -c "$B/source.sha256" && echo R135C_ROLLED_BACK || echo "RESTORE_REQUIRED $B"
  else echo "VERIFY_SOURCE $B"; fi
 fi
 rm -f -- "$T"
 exit "$rc"
}
trap finish135c EXIT
trap 'exit 130' INT TERM HUP
cp "$B/candidate.php" "$T"
chmod --reference="$F" "$T"
cmp "$B/candidate.php" "$T"
sha256sum -c "$B/source.sha256"
armed=1
mv -f "$T" "$F"
cmp "$B/candidate.php" "$F"
test135c "$F"
sha256sum "$F" | tee "$B/installed.sha256"
armed=0
echo "R135C_APPLY_OK $B"
