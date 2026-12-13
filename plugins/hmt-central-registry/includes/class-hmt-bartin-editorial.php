<?php

final class HMT_Bartin_Editorial {
    public static function render(string $html, string $language): string {
        $original = $html;
        $en = $language === 'en';
        $copy = static function (string $tr, string $english) use ($en): string {
            return esc_html($en ? $english : $tr);
        };
        $credit = '<small class="hmt-bartin-credit">' . $copy('Fotoğraflar', 'Photography') . ': '
            . '<a href="https://commons.wikimedia.org/wiki/File:Bart%C4%B1n_Amasra.jpg">Muhammet Dilmaç</a> · '
            . '<a href="https://commons.wikimedia.org/wiki/File:Bart%C4%B1n_Yolu.jpg">Zhryldiz</a> · '
            . '<a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a> · '
            . $copy('Görseller ekrana göre kırpılır.', 'Images are cropped to fit the screen.') . '</small>';

        $sections = require __DIR__ . '/../data/bartin-home.php';
        foreach ($sections as [$from, $to, $markup]) {
            $pattern = '~(<!-- ' . preg_quote($from, '~') . ' -->).*?(?=<!-- ' . preg_quote($to, '~') . ' -->)~s';
            $next = preg_replace_callback($pattern, static function ($matches) use ($markup) {
                return $matches[1] . "\n" . $markup . "\n";
            }, $html, -1, $count);
            if ($count !== 1 || $next === null) {
                return $original;
            }
            $html = $next;
        }

        $image = wp_get_attachment_image_url(9635, 'large');
        $forest = wp_get_attachment_image_url(9636, 'large');
        if (!$image || !$forest) {
            return $original;
        }
        $legacy = 'https://hellomyturkiye.com/wp-content/uploads/2026/11/';
        $html = strtr($html, array(
            '<div class="ht-feature" style="background-image:url(\'' . $legacy . 'denizli-pamukkale.jpg' =>
                '<div class="ht-feature" style="background-image:url(\'' . esc_url($forest),
            $legacy . 'denizli-pamukkale.jpg' => esc_url($image),
            $legacy . 'Denizli-gezilecek-yerler.jpg' => esc_url($image),
            $legacy . 'Denizli-Gastronomi.jpg' => esc_url($forest),
            "<h1>Bartin'yi Keşfedin</h1>" => '<h1>' . $copy('Bartın’ı Keşfedin', 'Explore Bartın') . '</h1>',
            'Bartin Keşif ve Yaşam Rehberi' => $copy('Bartın Gezi Rehberi', 'Bartın travel guide'),
            "Bartin'nin tarihi dokusundan doğal güzelliklerine, yöresel lezzetlerinden ulaşım ve konaklama seçeneklerine kadar tüm rehber detayları tek yerde." =>
                $copy('Bartın Çayı kıyısından Amasra’nın limanlarına, Kurucaşile’nin kıyılarına ve Ulus’un ormanlarına uzanan rotaları keşfedin.',
                    'Explore the riverfront in Bartın, the harbours of Amasra, the coast of Kurucaşile and the forests around Ulus.'),
            '<div class="ht-feature-btns">' => $credit . '<div class="ht-feature-btns">',
            "Bartin'de İşletmeniz mi Var?" => $copy('Bartın’da işletmeniz mi var?', 'Run a business in Bartın?'),
            'Durumunuzu kendi dilinizde anlatın; Hello My Türkiye bunu doğrulanmış sağlayıcılardan oluşan gerçek bir listeye dönüştürsün.' =>
                $copy('Gezilecek yer, yemek, konaklama veya ulaşım hakkında web’de arama yapın.',
                    'Search the web for places, food, accommodation or transport information.'),
            'Bartin Keşif Rehberi' => $copy('Bartın’ı Keşfet', 'Discover Bartın'),
            "Bartin'nin tüm güzelliklerini, tarihi yerlerini ve yerel yaşamını keşfedin." =>
                $copy('Tarihî limanı, akarsu kıyısını ve ormanları keşfedin.',
                    'Explore the historic harbour, riverfront and forest landscapes.'),
        ));
        $contact = esc_url(home_url($en ? '/en/contact-us/' : '/iletisim/'));
        $directory = esc_url(home_url($en ? '/en/add-listing/' : '/listeleme-ekle/'));
        $html = preg_replace(
            '~<a\b[^>]*href="#"[^>]*class="ht-(?:nav-link|mobile-link|mobile-account-btn|account-btn|footer-link)"[^>]*>[^<]*</a>~u',
            '',
            $html
        ) ?? $html;
        $html = preg_replace_callback('~<a\b[^>]*class="(ht-btn-add-biz|ht-btn-outline)"[^>]*>[^<]*</a>~u',
            static function ($match) use ($copy, $contact, $directory) {
                $class = $match[1];
                if (strpos($match[0], 'Tanıtım ve Reklam') !== false) {
                    return '<a class="' . $class . '" href="' . $contact . '">'
                        . $copy('Tanıtım ve reklam bilgisi', 'Advertising information') . ' →</a>';
                }
                if ($class === 'ht-btn-outline' && strpos($match[0], 'İşletme Girişi') !== false) {
                    return '';
                }
                if ($class === 'ht-btn-add-biz' && strpos($match[0], 'İşletmeni Ekle') !== false) {
                    return '<a class="' . $class . '" href="' . $directory . '">'
                        . $copy('İşletmeni Ekle', 'List your business') . ' →</a>';
                }
                return $match[0];
            }, $html) ?? $html;
        if ($en) {
            $html = str_replace(esc_url(home_url('/listeleme-ekle/')), $directory, $html);
        }
        $labels = array(
            'Gezilecek Yerler' => 'Places to visit', 'Ulaşım Rehberi' => 'Getting around',
            'İşletmeni Ekle' => 'List your business', 'Bartin\'de İşletmeniz mi Var?' => 'Run a business in Bartın?',
            'Otelinizi, restoranınızı veya yerel hizmetinizi Hello My Türkiye rehberine ekleyin. Bölgenizi keşfeden binlerce ziyaretçiye ulaşın.' =>
                'Add your hotel, restaurant or local service to the Hello My Türkiye directory.',
            'Türkiye, sade ve kolay.' => 'Find your way around Bartın',
            'Nereden başlayacağınızı bilmiyor musunuz?' => 'Looking for something specific?',
            'Durumunuzu kendi dilinizde anlatın; Hello My Türkiye bunu doğrulanmış sağlayıcılardan oluşan gerçek bir listeye dönüştürsün.' =>
                'Search the web for places, food, accommodation or transport information.',
            'Bartin içinde ne aramak istediğinizi yazın...' => 'What are you looking for in Bartın?',
            'Bartin gezilecek yerler.' => 'Places to visit in Bartın', 'Bartin ne yenir?' => 'Food in Bartın',
            'Bartin otelleri.' => 'Hotels in Bartın', 'Bartin nasıl gidilir?' => 'Getting to Bartın',
            'Bartin Keşif Rehberi' => 'Discover Bartın',
            "Bartin'nin tüm güzelliklerini, tarihi yerlerini ve yerel yaşamını keşfedin." =>
                'Explore the province’s historic harbour, riverfront and forest landscapes.',
            'Rehberi Aç' => 'Open the guide', 'Yol Tarifi Al' => 'Get directions',
            'İşletmen İçin Tanıtım Seçeneklerini Öğren' => 'Promote your business',
            'İşletme rehberine kayıt olmakla ücretli tanıtım seçenekleri farklı işlemlerdir. Reklam, sponsorluk veya iş birliği hakkında bilgi almak için bizimle iletişime geçebilirsiniz.' =>
                'A directory listing is separate from paid promotion. Contact us about advertising, sponsorship or partnerships.',
            'Tanıtım ve Reklam Bilgisi' => 'Advertising information',
            'İnsanları Türkiye genelindeki doğrulanmış işletmelerle buluşturan ulusal platform.' =>
                'Find verified businesses across Türkiye.',
            'Hızlı Erişim' => 'Quick links', "Türkiye'de ara" => 'Search Türkiye',
            'Güncel fırsatlar' => 'Latest offers', 'Hesabım' => 'My account', 'Etkinlikler' => 'Events',
            'Şehirler' => 'Cities', 'Keşfet' => 'Explore', 'KEŞFET' => 'EXPLORE', 'Ara' => 'Search', 'Menü' => 'Menu',
            'İletişim' => 'Contact', 'Gizlilik Politikası' => 'Privacy policy', 'Kullanım Koşulları' => 'Terms of use',
            'Tüm hakları saklıdır.' => 'All rights reserved.',
            'İşletmeler İçin' => 'For businesses',
            "İşletmenizi Hello My Türkiye'ye ekleyin ve Türkiye'yi keşfeden ziyaretçilere ulaşın." =>
                'List your business and reach visitors exploring Türkiye.',
        );
        if ($en) {
            $html = preg_replace_callback('~>([^<>]+)<|\b(aria-label|placeholder)="([^"]*)"~u', static function ($m) use ($labels) {
                if (!empty($m[2])) {
                    return $m[2] . '="' . ($labels[$m[3]] ?? $m[3]) . '"';
                }
                $text = trim($m[1]);
                $arrow = substr($text, -strlen(' →')) === ' →' ? ' →' : '';
                $label = $arrow ? substr($text, 0, -strlen($arrow)) : $text;
                return isset($labels[$label]) ? '>' . esc_html($labels[$label] . $arrow) . '<' : $m[0];
            }, $html) ?? $html;
        }
        return preg_replace('~\bBartin\b~u', 'Bartın', $html) ?? $html;
    }
}
