<?php
/** HMT Design Center 1.6.1 — 30 original ornamental background assets.
 * Passive registry. No frontend enqueue/hook except admin read-only gallery.
 * Existing Zonguldak pages remain unchanged.
 */
if (!defined('ABSPATH')) exit;
function hmt_dc_ds_ornament_patterns(){
    $items=array(
        array('id'=>'01','name'=>'Çift Dantel Bordürü','file'=>'ornament-01.svg'),
        array('id'=>'02','name'=>'Sarmaşık Köşeler','file'=>'ornament-02.svg'),
        array('id'=>'03','name'=>'Eski Kitap Tezhibi','file'=>'ornament-03.svg'),
        array('id'=>'04','name'=>'İnci Nokta Zinciri','file'=>'ornament-04.svg'),
        array('id'=>'05','name'=>'Kıvrımlı Ferforje','file'=>'ornament-05.svg'),
        array('id'=>'06','name'=>'Çiçekli Kemer','file'=>'ornament-06.svg'),
        array('id'=>'07','name'=>'İşlemeli Pencere','file'=>'ornament-07.svg'),
        array('id'=>'08','name'=>'Yarım Ay Danteli','file'=>'ornament-08.svg'),
        array('id'=>'09','name'=>'Narin Dal Çerçevesi','file'=>'ornament-09.svg'),
        array('id'=>'10','name'=>'Rokoko Yaprakları','file'=>'ornament-10.svg'),
        array('id'=>'11','name'=>'Pusula Rozeti','file'=>'ornament-11.svg'),
        array('id'=>'12','name'=>'Kafes Oyması','file'=>'ornament-12.svg'),
        array('id'=>'13','name'=>'Minik Yıldız Taçları','file'=>'ornament-13.svg'),
        array('id'=>'14','name'=>'Altın Hatıra Çizgisi','file'=>'ornament-14.svg'),
        array('id'=>'15','name'=>'Gül Kurusu Nakışı','file'=>'ornament-15.svg'),
        array('id'=>'16','name'=>'Kordonlu Köşe','file'=>'ornament-16.svg'),
        array('id'=>'17','name'=>'Antik Mozaik Şeridi','file'=>'ornament-17.svg'),
        array('id'=>'18','name'=>'İnce Dalga Örgüsü','file'=>'ornament-18.svg'),
        array('id'=>'19','name'=>'Çifte Çelenk','file'=>'ornament-19.svg'),
        array('id'=>'20','name'=>'Mühürlü Parşömen','file'=>'ornament-20.svg'),
        array('id'=>'21','name'=>'İpek İlmekleri','file'=>'ornament-21.svg'),
        array('id'=>'22','name'=>'Simetrik Saray Deseni','file'=>'ornament-22.svg'),
        array('id'=>'23','name'=>'Yapraklı Taç','file'=>'ornament-23.svg'),
        array('id'=>'24','name'=>'Mücevher Danteli','file'=>'ornament-24.svg'),
        array('id'=>'25','name'=>'Kıvrılan Yol İzi','file'=>'ornament-25.svg'),
        array('id'=>'26','name'=>'Anadolu Geometrisi','file'=>'ornament-26.svg'),
        array('id'=>'27','name'=>'Çiçek Taçyaprakları','file'=>'ornament-27.svg'),
        array('id'=>'28','name'=>'Gülbezek Madalyon','file'=>'ornament-28.svg'),
        array('id'=>'29','name'=>'İnce Zincir Nakışı','file'=>'ornament-29.svg'),
        array('id'=>'30','name'=>'Şehir Hatırası Çerçevesi','file'=>'ornament-30.svg'),
    );
    return apply_filters('hmt_dc_ds_ornament_patterns',$items);
}
function hmt_dc_ds_ornament_asset($index){
    $index=(int)$index;
    if($index<1 || $index>30) return '';
    $name=sprintf('ornament-%02d.svg',$index);
    $dir=HMT_DC_DIR.'assets/ornament-backgrounds/'.$name;
    if(!is_readable($dir))return '';
    return plugins_url('assets/ornament-backgrounds/'.$name,HMT_DC_DIR.'hmt-design-center.php');
}
function hmt_dc_ds_topic_palette($key){
    $map=array(
        'places'=>array('accent'=>'#667353','paper'=>'#f3f2e6'),
        'holiday_planner'=>array('accent'=>'#8d635b','paper'=>'#fff4e8'),
        'events'=>array('accent'=>'#89527b','paper'=>'#fcf0f7'),
        'restaurants'=>array('accent'=>'#93533e','paper'=>'#fff3e8'),
        'accommodation'=>array('accent'=>'#876d56','paper'=>'#f7f1e8'),
        'beaches'=>array('accent'=>'#497e8a','paper'=>'#edf7f8'),
        'transport'=>array('accent'=>'#56738c','paper'=>'#f1f5f9'),
        'history'=>array('accent'=>'#997045','paper'=>'#f9f2e6'),
        'shopping'=>array('accent'=>'#a05b74','paper'=>'#fff2f5'),
        'education'=>array('accent'=>'#637399','paper'=>'#f3f4fa'),
        'medical'=>array('accent'=>'#548b82','paper'=>'#f2f8f5'),
        'pharmacies'=>array('accent'=>'#4c897b','paper'=>'#f1f7f5'),
        'private_clinics'=>array('accent'=>'#648c88','paper'=>'#eef8f5'),
        'dentistry'=>array('accent'=>'#608d99','paper'=>'#f0f8fa'),
        'psychology'=>array('accent'=>'#92759b','paper'=>'#f8f3fb'),
        'opticians'=>array('accent'=>'#6378a5','paper'=>'#f3f5fb'),
        'hearing_aids'=>array('accent'=>'#7a6f9e','paper'=>'#f5f3fc'),
        'economy'=>array('accent'=>'#887356','paper'=>'#f7f3eb'),
        'municipality'=>array('accent'=>'#686b86','paper'=>'#f3f3f9'),
        'sports'=>array('accent'=>'#658a5f','paper'=>'#f3f8f0'),
        'about'=>array('accent'=>'#776874','paper'=>'#f8f4f6'),
        'home'=>array('accent'=>'#9c3650','paper'=>'#fff4ed'),
        'cities'=>array('accent'=>'#9c3650','paper'=>'#fff4ed'),
    );
    return $map[sanitize_key($key)] ?? $map['home'];
}
add_action('admin_menu',function(){
    add_submenu_page('hmt-design-center','HMT 30 Desen Kütüphanesi','30 Desen Kütüphanesi','manage_options','hmt-dc-ornament-gallery',function(){
        if(!current_user_can('manage_options'))return;
        echo '<div class="wrap"><h1>HMT Tasarım Merkezi — 30 Özgün Süsleme</h1><p>Yalnızca Bartın #9596 sistem pilotu kullanır. Diğer sayfalara otomatik müdahale edilmez. Her açıklama sırasıyla 01–30 arasından kendi desenini alır. Konu simgesi ve rengi ayrıca merkezi profilden gelir.</p><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:16px;max-width:1440px">';
        foreach(hmt_dc_ds_ornament_patterns() as $row){
            $src=hmt_dc_ds_ornament_asset((int)$row['id']);
            echo '<div style="background:#fffaf4;border:1px solid #ead9cb;border-radius:12px;overflow:hidden;padding:10px"><img src="'.esc_url($src).'" alt="" style="width:100%;height:125px;object-fit:fill"><p style="margin:6px 0 2px;color:#84324a;font-weight:700">'.esc_html($row['id'].' — '.$row['name']).'</p></div>';
        }
        echo '</div></div>';
    });
},85);
