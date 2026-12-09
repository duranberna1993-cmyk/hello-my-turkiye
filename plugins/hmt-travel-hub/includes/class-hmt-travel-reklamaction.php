<?php
if (!defined('ABSPATH')) exit;
/** Read-only shortlist of observed offers, not a partner registry or publishing API. */
final class HMT_Travel_ReklamAction_070 {
    const OBSERVED='2026-11-27';
    const PANEL='https://my.reklamaction.com/publisher/#!/offers?limit=50&page=1';
    // ID, brand, advertised payout (not income), suggested editorial category.
    const OFFERS=[
        61440=>['Tatildekirala.com','%3,50 CPS','Konaklama'],
        12435=>['Touristica','%2,50 CPS','Konaklama / etkinlik'],
        62316=>['Teknevia','%2,00 CPS','Deniz ve plajlar / etkinlik'],
        2487=>['Columbia','%6,50 CPS','Spor / alışveriş'],
        1603=>['Sportive','%6,50 CPS','Spor / alışveriş'],
        60536=>['Sporthink','%6,00 CPS','Spor / alışveriş'],
        56351=>['PUMA','%6,00 CPS','Spor / alışveriş'],
        62566=>['North Sails','%5,00 CPS','Alışveriş'],
        62376=>['FLO','%7,50 CPS','Alışveriş'],
        62228=>['Sporpark','%4,00 CPS','Spor / alışveriş'],
        61650=>['Slazenger','%3,00 CPS','Spor / alışveriş'],
        62564=>['Novakid','20 USD CPA','Eğitim'],
        62220=>['Tonguç Akademi','%5,50 CPS','Eğitim'],
        62221=>['Tonguç Mağaza','%5,50 CPS','Eğitim'],
        2541=>['D&R','%2,50 CPS','Eğitim / alışveriş'],
        62144=>['Kütahya Porselen','%4,00 CPS','Alışveriş'],
        61826=>['Madame Coco','%4,00 CPS','Alışveriş'],
        3678=>["Colin's",'%9,00 CPS','Alışveriş'],
        57791=>['Toyzz Shop','%7,20 CPS','Alışveriş'],
        5533=>['Koton','%4,50 CPS','Alışveriş'],
    ];
    public static function records(): array {
        if (!HMT_Travel_Hub_030::permitted()) return [];
        $out=[];
        foreach(self::OFFERS as $id=>$v){
            $out[$id]=['name'=>$v[0],'payout'=>$v[1],'suggested_category'=>$v[2],
                'application'=>$id===61440?'pending':'unverified',
                'website_permission'=>$id===61440?'denied':'unverified',
                'note'=>$id===61440?'Sosyal medya izinli; web sitesi yasak. Notta Desa.com.tr geçiyor; yazılı açıklama bekleniyor.':'Kampanya listesinde görüldü; başvuru ve web sitesi izni doğrulanmadı.',
                'publishable'=>false];
        }
        return $out;
    }
    public static function menu(): void {
        if (!HMT_Travel_Hub_030::permitted()) return;
        add_management_page('HMT ReklamAction','HMT ReklamAction','manage_options','hmt-travel-reklamaction',['HMT_Travel_ReklamAction_070','page']);
    }
    public static function page(): void {
        if (!HMT_Travel_Hub_030::permitted()) return;
        echo '<div class="wrap"><h1>HMT Seyahat Merkezi — ReklamAction</h1><p>Onay bekleyen kampanya adayları. Gözlem: '.esc_html(self::OBSERVED).'. Kullanıcı hesap yöneticisine e-posta gönderdiğini bildirdi; yanıt doğrulanmadı.</p><p>Bu ekran salt okunurdur. Ziyaretçilere reklam veya bağlantı gösterilmez. Oranlar katalogda görülen teklif koşullarıdır, gerçek kazanç değildir. Şehir, dil, medya ve takip bağlantısı izinleri ayrı doğrulanacaktır.</p><p><a href="'.esc_attr(self::PANEL).'" target="_blank" rel="noopener noreferrer">ReklamAction teklif yönetimi</a></p><div style="overflow-x:auto"><table class="widefat striped"><thead><tr>';
        foreach(['ID','Marka','Teklif oranı','Önerilen alan','Başvuru','Web sitesi izni','Durum / not'] as $head) echo '<th scope="col">'.esc_html($head).'</th>';
        echo '</tr></thead><tbody>';
        foreach(self::records() as $id=>$v){
            echo '<tr><th scope="row">'.esc_html((string)$id).'</th>';
            foreach([$v['name'],$v['payout'],$v['suggested_category'],$v['application']==='pending'?'Beklemede':'Doğrulanmadı',$v['website_permission']==='denied'?'Yasak':'Doğrulanmadı','Kapalı — '.$v['note']] as $cell) echo '<td>'.esc_html($cell).'</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div><p>Airalo ReklamAction kampanyası duraklatılmış olduğundan listeye alınmadı. İzinli sosyal medya kampanyaları otomatik olarak web kampanyası sayılmaz. Yazılı onay gelmeden etkinleştirme yapılmaz.</p></div>';
    }
}
