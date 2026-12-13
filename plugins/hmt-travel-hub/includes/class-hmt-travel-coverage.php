<?php
if (!defined('ABSPATH')) exit;
/** Read-only single-context diagnostics. Never expose URLs or partner identifiers. */
final class HMT_Travel_Coverage_050 {
    public static function inspect($city,$lang): array {
        if (!HMT_Travel_Hub_030::permitted()) return ['state'=>'denied'];
        try {
            $ctx=HMT_Travel_Hub_030::context($city,$lang);
            if (!$ctx) return ['state'=>'invalid_context'];
            $bridge=HMT_Travel_Hub_030::bridge();
            if (!is_object($bridge)||!is_callable([$bridge,'affiliate_offers'])) return ['state'=>'missing_bridge'];
            $groups=HMT_Travel_Hub_030::offers($ctx,$bridge);
            $counts=[];
            foreach (HMT_Travel_Hub_030::PROVIDERS as $host=>$provider) {
                $counts[$provider['name']]=array_fill_keys(HMT_Travel_Hub_030::TOPICS,0);
                foreach ($groups[$host]??[] as $offer) ++$counts[$provider['name']][$offer['topic']];
            }
            return ['state'=>'ok','city'=>$ctx['city'],'lang'=>$ctx['lang'],'name'=>$ctx['name'],'counts'=>$counts];
        } catch (Throwable $e) { return ['state'=>'unavailable']; }
    }
    public static function page(): void {
        if (!HMT_Travel_Hub_030::permitted()) return;
        $city='';$lang='tr';$result=null;
        echo '<div class="wrap"><h1>HMT Seyahat Merkezi — bağlantı kapsaması</h1><p>Mevcut merkezi köprüden seçilen bir şehir ve dil için önizlemede gösterilebilen bağlantı sayısı. Sağlayıcı hesabı, komisyon, URL erişimi veya rezervasyon kabulü değildir. Tekrarlanan bağlantılar ve önizleme sınırı uygulanır.</p>';
        if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
            check_admin_referer('hmt_travel_coverage_050');
            $city=is_string($_POST['hmt_city']??null)?wp_unslash($_POST['hmt_city']):'';
            $lang=is_string($_POST['hmt_lang']??null)?wp_unslash($_POST['hmt_lang']):'';
            $result=self::inspect($city,$lang);
        }
        echo '<form method="post">'; wp_nonce_field('hmt_travel_coverage_050');
        echo '<p><label>Şehir <select name="hmt_city" required><option value="">Seçin</option>';
        try {
            $catalog=class_exists('HMT_Registry')&&is_callable(['HMT_Registry','catalog'])?HMT_Registry::catalog():[];
            foreach (($catalog['provinces']??[]) as $key=>$row) {
                if (!is_string($key)||!preg_match('/^[a-z0-9-]{1,64}$/D',$key)||!is_string($row['tr']??null)) continue;
                echo '<option value="'.esc_attr($key).'"'.($city===$key?' selected':'').'>'.esc_html($row['tr']).'</option>';
            }
        } catch (Throwable $e) { /* no alternate catalogue */ }
        echo '</select></label></p><p><label>Dil <select name="hmt_lang"><option value="tr"'.($lang==='tr'?' selected':'').'>Türkçe</option><option value="en"'.($lang==='en'?' selected':'').'>English</option></select></label></p>';
        submit_button('Bağlantıları incele'); echo '</form>';
        if ($result!==null) {
            if ($result['state']!=='ok') {
                $messages=['invalid_context'=>'Şehir ve dil için yayımlanmış, doğrulanmış eşleşme yok.','missing_bridge'=>'Merkezi ortaklık köprüsü bulunamadı.','unavailable'=>'Merkezi veri okunamadı.'];
                echo '<p role="status">'.esc_html($messages[$result['state']]??'İşlem yapılamadı.').'</p>';
            } else {
                echo '<h2>'.esc_html($result['name'].' / '.$result['lang']).'</h2><div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th scope="col">Sağlayıcı</th>';
                foreach (['Ulaşım','Konaklama','Etkinlik','Gezilecek yerler'] as $label) echo '<th scope="col">'.esc_html($label).'</th>';
                echo '<th scope="col">Toplam</th></tr></thead><tbody>';
                foreach ($result['counts'] as $provider=>$counts) {
                    echo '<tr><th scope="row">'.esc_html($provider).'</th>';
                    foreach ($counts as $count) echo '<td>'.esc_html((string)$count).'</td>';
                    echo '<td>'.esc_html((string)array_sum($counts)).'</td></tr>';
                }
                echo '</tbody></table></div><p>0: bu kapsamda önizleme için uygun bağlantı bulunamadı. Bu sayı iş ortaklığının olmadığı anlamına gelmez.</p>';
            }
        }
        echo '</div>';
    }
}
