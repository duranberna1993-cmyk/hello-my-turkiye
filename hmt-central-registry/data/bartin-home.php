<?php

$link = static function (string $href, string $label, string $class): string {
    return '<a class="' . esc_attr($class) . '" href="' . esc_url($href) . '">' . $label . '</a>';
};
$official = 'https://www.bartin.gov.tr/bartin-tarihi-ve-cografi-yapisi';
$directory = home_url($en ? '/en/add-listing/' : '/listeleme-ekle/');
$guide = $copy('Bartın Çayı, tarihî limanlar ve kıyı rotaları', 'Riverfront, historic harbours and coastal routes');
$overview = '<section class="ht-section" id="il-rehberi"><div class="ht-info-card"><div><h2 class="ht-info-title">'
    . $copy('Batı Karadeniz’de Bartın', 'Bartın on the western Black Sea') . '</h2><p class="ht-info-text">'
    . $copy('Bartın Batı Karadeniz’dedir. Bartın Çayı il merkezinden geçer. Amasra, Kurucaşile ve Ulus, Merkez ile birlikte ilin dört ilçesini oluşturur.',
        'Bartın lies on the western Black Sea. The Bartın River passes through its provincial centre. The province has four districts: Merkez, Amasra, Kurucaşile and Ulus.')
    . '</p>' . $link($official, $copy('Bartın Valiliği', 'Bartın Governor’s Office'), 'ht-guide-link')
    . '</div><div class="ht-sidebar-box"><h3 class="ht-sidebar-title">' . $copy('İlçeler', 'Districts')
    . '</h3><p>Merkez · Amasra · Kurucaşile · Ulus</p></div></div></section>';

$transport = '<div id="ulasim-rehberi"></div><h2 class="ht-section-title">' . $copy('Bartın’a ulaşım', 'Getting to Bartın')
    . '</h2><div class="ht-transport-grid">';
foreach (array(
    array('Karayolu', 'By road', 'Bartın il merkezi için karayolu güzergâhını haritada inceleyin.',
        'Use the map to check your road route to central Bartın.', 'Bartın Merkez'),
    array('Şehirlerarası otobüs', 'Intercity buses', 'Bilet almadan önce güncel otogar ve sefer bilgilerini işletmeciden kontrol edin.',
        'Confirm the terminal and current departures with the bus operator before buying a ticket.', 'Bartın Otogarı'),
) as [$tr, $english, $tr_text, $en_text, $target]) {
    $transport .= '<div class="ht-transport-card"><h3>' . $copy($tr, $english) . '</h3><p>' . $copy($tr_text, $en_text)
        . '</p><div class="ht-card-actions">' . $link('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($target),
            $copy('Haritada göster', 'View on map'), 'ht-btn-action-secondary') . '</div></div>';
}
$transport .= '</div>';

$places = '<div class="ht-places-container" id="gezilecek-yerler"><h2 class="ht-section-title">' . $guide . '</h2>';
foreach (array(
    array('Amasra’nın tarihi', 'Amasra’s history',
        'Amasra Kalesi ve Kuşkayası Yol Anıtı, ilçenin tarihini keşfetmek için iki duraktır.',
        'Amasra Castle and the Kuşkayası Road Monument are two places to explore the district’s history.',
        'https://www.bartin.gov.tr/bartin-kultur---turizm'),
    array('Ulus’un yaylaları', 'The uplands of Ulus',
        'Uluyayla, Ulus ilçesindeki doğa rotalarından biridir. Yola çıkmadan önce yol ve hava durumunu kontrol edin.',
        'Uluyayla is an upland destination in Ulus district. Check road and weather conditions before setting out.',
        'https://www.bartin.gov.tr/ulus-kultur---turizm1'),
) as [$tr, $english, $tr_text, $en_text, $source]) {
    $places .= '<div class="ht-article-section"><div class="ht-article-body"><h3>' . $copy($tr, $english)
        . '</h3><p>' . $copy($tr_text, $en_text) . '</p>'
        . $link($source, $copy('Valilik rehberi', 'Governor’s Office guide'), 'ht-guide-link') . '</div></div>';
}
$places .= '</div>';

$districts = '<h2 class="ht-section-title" id="bartin-ilceler">' . $copy('Bartın’ın dört ilçesi', 'Bartın’s four districts')
    . '</h2><div class="ht-districts-grid">';
foreach (array(
    array('Merkez', 'Bartın Çayı kıyısındaki il merkezi.', 'The provincial centre on the Bartın River.', 'Bartın Merkez', $official),
    array('Amasra', 'Kalesi ve limanlarıyla tanınan kıyı ilçesi.', 'A coastal district known for its castle and harbours.', 'Amasra Bartın', 'https://www.bartin.gov.tr/bartin-kultur---turizm'),
    array('Kurucaşile', 'Batı Karadeniz kıyısında, ahşap tekne yapımıyla tanınan ilçe.', 'A Black Sea coastal district known for wooden boatbuilding.', 'Kurucaşile Bartın', 'https://www.bartin.gov.tr/kurucasile-kultur---turizm1'),
    array('Ulus', 'Uluyayla gibi orman ve yayla rotalarına açılan iç kesim ilçesi.', 'An inland district with forest and upland destinations such as Uluyayla.', 'Ulus Bartın', 'https://www.bartin.gov.tr/ulus-kultur---turizm1'),
) as [$name, $tr_text, $en_text, $target, $source]) {
    $districts .= '<article class="ht-district-card"><h3>' . esc_html($name) . '</h3><p>' . $copy($tr_text, $en_text)
        . '</p><div class="ht-district-links">'
        . $link('https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($target),
            $copy('Yol tarifi', 'Directions'), 'ht-dist-map')
        . $link($source, $copy('İlçe bilgisi', 'District information'), 'ht-guide-link') . '</div></article>';
}
$districts .= '</div>';

$food = '<div class="ht-food-container" id="ne-yenir"><h2 class="ht-section-title">'
    . $copy('Yöresel lezzetler', 'Local food') . '</h2><div class="ht-food-grid"><article class="ht-food-card"><div class="ht-food-body"><h3>'
    . $copy('Bartın mutfağı', 'Bartın cuisine') . '</h3><p>'
    . $copy('Yöresel yemekler ve mutfak kültürü için Bartın İl Kültür ve Turizm Müdürlüğü rehberine bakabilirsiniz.',
        'The Bartın Provincial Directorate of Culture and Tourism publishes information on local food traditions.')
    . '</p>' . $link('https://bartin.ktb.gov.tr/', $copy('İl Kültür ve Turizm Müdürlüğü', 'Provincial tourism office'), 'ht-guide-link')
    . '</div></article></div></div>';

$guide_links = array(
    array('#gezilecek-yerler', $copy('Gezilecek yerler ve kültür', 'Places and culture')),
    array('#ulasim-rehberi', $copy('Ulaşım', 'Transport')),
    array('#bartin-ilceler', $copy('İlçeler', 'Districts')),
    array('#ne-yenir', $copy('Yöresel mutfak', 'Local food')),
    array($directory, $copy('İşletmeni ekle', 'List your business')),
);
$topics = '<h2 class="ht-section-title">' . $copy('Bartın rehberinde gezin', 'Explore the Bartın guide') . '</h2><div class="ht-topics-grid">';
foreach ($guide_links as [$href, $label]) {
    $topics .= $link($href, $label, 'ht-topic-item');
}
$topics .= '</div>';

return array(
    array('ÖZET KART & KÜNYE', 'İSTATİSTİK BAR', $overview),
    array('İSTATİSTİK BAR', 'ULAŞIM REHBERİ',
        '<section class="ht-booking-section"><h2>' . $copy('Bilet ve konaklama', 'Tickets and accommodation')
        . '</h2><p>' . $copy('Seferleri ve konaklama seçeneklerini sağlayıcının sitesinde kontrol edin.',
            'Check transport and accommodation options on the provider’s website.') . '</p>'
        . $link('https://www.bilet.com/', $copy('Bilet.com’u aç', 'Open Bilet.com'), 'ht-btn-bilet') . '</section>'),
    array('ULAŞIM REHBERİ', 'GEZİLECEK YERLER / MAKALELER', $transport),
    array('GEZİLECEK YERLER / MAKALELER', 'NE YENİR? (YÖRESEL LEZZETLER)', $places),
    array('NE YENİR? (YÖRESEL LEZZETLER)', 'GÜNLÜK İHTİYAÇLAR', $food),
    array('GÜNLÜK İHTİYAÇLAR', 'İŞLETME BANNER', $topics),
    array('İLGİ ALANINA GÖRE KEŞFET (İNTERAKTİF)', 'FEATURE BANNER', ''),
    array('İLÇELER GRİDİ (RESMİ SİTE VE YOL TARİFİ)', 'AD BOX', $districts),
    array('SİLO LİNKS BÖLÜMÜ', 'FOOTER', '</div>'),
);
