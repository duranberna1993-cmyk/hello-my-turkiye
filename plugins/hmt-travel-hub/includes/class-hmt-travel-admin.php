<?php
if (!defined('ABSPATH')) exit;
final class HMT_Travel_Admin_040 {
    public static function menu(): void {
        if (!HMT_Travel_Hub_030::permitted()) return;
        add_management_page('HMT Seyahat Merkezi','HMT Seyahat Merkezi','manage_options','hmt-travel-report',['HMT_Travel_Admin_040','page']);
    }
    private static function upload(string $key): ?string {
        if(!isset($_FILES[$key])) return null;
        $f=$_FILES[$key];
        if(is_array($f)&&($f['error']??null)===UPLOAD_ERR_NO_FILE)return null;
        if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))throw new InvalidArgumentException();
        $data=file_get_contents($f['tmp_name'],false,null,0,HMT_Travel_Report_040::MAX_BYTES+1);
        if($data===false||strlen($data)>HMT_Travel_Report_040::MAX_BYTES)throw new InvalidArgumentException();
        return $data;
    }
    public static function page(): void {
        if(!HMT_Travel_Hub_030::permitted())return;
        echo '<div class="wrap"><h1>HMT Seyahat Merkezi — gelir raporu önizlemesi</h1><p>Yalnızca staging yöneticileri. Dosyalar kaydedilmez; harici servis çağrısı yapılmaz. Rapor, yüklediğiniz normalleştirilmiş veriye dayanır; sağlayıcı tarafından bağımsız doğrulanmış değildir.</p><p>Bilet.com ve GetYourGuide bağlantıları mevcut merkezi köprüden okunur. Travelpayouts yetkisi doğrulanmadığı için etkinleştirilmez.</p>';
        $month=wp_date('Y-m');$result=null;
        if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
            check_admin_referer('hmt_travel_report_040');
            try {
                $month=is_string($_POST['hmt_month']??null)?wp_unslash($_POST['hmt_month']):'';
                $catalog=class_exists('HMT_Registry')?HMT_Registry::catalog():[];
                $cities=[];foreach(array_keys($catalog['provinces']??[]) as $city){if(HMT_Travel_Hub_030::context($city,'tr')&&HMT_Travel_Hub_030::context($city,'en'))$cities[$city]=true;}
                $result=HMT_Travel_Report_040::summarize(self::upload('hmt_clicks'),self::upload('hmt_commissions'),$cities,$month);
            } catch(Throwable $e){echo '<div class="notice notice-error"><p>Rapor okunamadı. CSV şemasını, kayıt kapsamını ve dosya boyutunu kontrol edin.</p></div>';}
        }
        echo '<form method="post" enctype="multipart/form-data">';wp_nonce_field('hmt_travel_report_040');
        echo '<p><label>Ay <input required type="month" name="hmt_month" value="'.esc_attr($month).'"></label></p><p><label>Tıklama özet CSV <input type="file" name="hmt_clicks" accept=".csv,text/csv"></label></p><p><label>Komisyon CSV <input type="file" name="hmt_commissions" accept=".csv,text/csv"></label></p><p>Her dosya en çok 512 KiB ve 5.000 kayıt. Kişisel veri içeren dosya yüklemeyin.</p>';submit_button('Raporu hesapla');echo '</form>';
        if($result!==null){
            echo '<h2>Tıklamalar (satış değildir)</h2>';
            if($result['clicks']===null)echo '<p>Veri yüklenmedi.</p>';
            else {self::breakdown(HMT_Travel_Report_040::click_breakdown($result['clicks'])); self::table($result['clicks'],false);}
            echo '<h2>Yüklenen komisyon kayıtları — para birimi ve durum ayrı</h2><p>Bekleyen, onaylanan, ödenen ve iptal edilen tutarlar birbirine eklenmez. Kayıt sayısı rezervasyon sayısı değildir.</p>';
            if($result['commissions']===null)echo '<p>Veri yüklenmedi.</p>';
            else self::table($result['commissions'],true);
        }
        echo '</div>';
    }
    private static function breakdown(array $summary): void {
        echo '<p><strong>Toplam tıklama: '.esc_html((string)$summary['total']).'</strong> — benzersiz ziyaretçi veya satış sayısı değildir.</p>';
        foreach (['provider'=>'Sağlayıcı','city'=>'Şehir','topic'=>'Konu','lang'=>'Dil'] as $key=>$label) {
            echo '<h3>'.esc_html($label).' bazında tıklamalar</h3>';
            if (!$summary[$key]) {echo '<p>Kayıt yok.</p>';continue;}
            echo '<table class="widefat striped"><thead><tr><th scope="col">'.esc_html($label).'</th><th scope="col">Tıklama</th></tr></thead><tbody>';
            foreach ($summary[$key] as $name=>$count) echo '<tr><th scope="row">'.esc_html((string)$name).'</th><td>'.esc_html((string)$count).'</td></tr>';
            echo '</tbody></table>';
        }
    }
    private static function table(array $rows,bool $money):void {
        if(!$rows){echo '<p>Seçili ayda kayıt yok.</p>';return;}
        $heads=$money?['Sağlayıcı','Para birimi','Durum','Kayıt','Tutar']:['Sağlayıcı','Şehir','Dil','Konu','Tıklama'];
        echo '<div style="overflow-x:auto"><table class="widefat striped"><thead><tr>';foreach($heads as $h)echo '<th scope="col">'.esc_html($h).'</th>';echo '</tr></thead><tbody>';
        foreach($rows as $key=>$value){echo '<tr>';foreach(explode('|',$key) as $c)echo '<td>'.esc_html($c).'</td>';if($money){echo '<td>'.esc_html((string)$value['records']).'</td><td>'.esc_html(HMT_Travel_Report_040::amount($value['amount_minor'])).'</td>';}else echo '<td>'.esc_html((string)$value).'</td>';echo '</tr>';}
        echo '</tbody></table></div>';
    }
}
