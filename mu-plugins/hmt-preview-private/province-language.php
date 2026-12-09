<?php
/** Shared presentation for the already authorized Zonguldak staging previews. */
if (!defined('ABSPATH')) exit;

final class HMT_Province_Preview_Language {

    public static function apply(string $html, string $lang, string $base = 'https://hellomyturkiye.com/hmt-test'): string
    {
        if (!in_array($base, ['https://hellomyturkiye.com/hmt-test', 'https://staging.hellomyturkiye.com'], true)) return $html;
        if ($lang !== 'en' || !preg_match('~<html\b[^>]*\blang=["\']en(?:-[a-z]+)?["\']~i', $html)) return $html;
        $footer = self::element($html,'footer','class=["\'][^"\']*\bhmtmotion__footer\b[^"\']*["\']');
        if ($footer) $html = substr_replace($html,self::footer($footer['text'], $base),$footer['start'],strlen($footer['text']));
        foreach (['cmplz-cookiebanner-container','cmplz-manage-consent'] as $id) {
            $part = self::element($html,'div','id=["\']'.$id.'["\']');
            if ($part) $html = substr_replace($html,self::consent($part['text']),$part['start'],strlen($part['text']));
        }
        if (strpos($html,'id="hmt-preview-language-css"') !== false) return $html;
        $style = '<style id="hmt-preview-language-css">'
            .'@media(max-width:768px){html[lang^="en"]:has(.cmplz-cookiebanner.cmplz-dismissed)'
            .' #cmplz-manage-consent button.cmplz-manage-consent.cmplz-show:not(.cmplz-hidden):not(.cmplz-dismissed)'
            .'{display:inline-flex;align-items:center;min-height:44px;bottom:0;transform:none;animation:none}}'
            .'.hmtmotion__footer .hmth-footer-legal{margin-top:1rem}'
            .'.hmtmotion__footer .hmth-footer-legal ul{list-style:none;padding:0;margin:0}'
            .'.hmtmotion__footer .hmth-footer-legal a:focus-visible{outline:2px solid #fff8f4;outline-offset:3px}'
            .'</style>';
        $end = stripos($html,'</head>');
        return $end === false ? $html : substr_replace($html,$style,$end,0);
    }

    private static function element($html, $tag, $attribute_re) {
        $start_re='~<'.preg_quote($tag,'~').'\b[^>]*'. $attribute_re .'[^>]*>~is';
        if (!preg_match($start_re,$html,$hit,PREG_OFFSET_CAPTURE)) return false;
        $start=$hit[0][1];
        $tail=substr($html,$start);
        if (!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$tail,$tokens,PREG_OFFSET_CAPTURE)) return false;
        $depth=0;
        foreach ($tokens[0] as $token) {
            $depth += (substr($token[0],1,1)==='/') ? -1 : 1;
            if ($depth===0) {
                $end=$start+$token[1]+strlen($token[0]);
                return array('start'=>$start,'end'=>$end,'text'=>substr($html,$start,$end-$start));
            }
        }
        return false;
    }

    private static function footer($footer, string $base) {
        if (strpos($footer, 'class="hmth-footer-legal"') !== false) return $footer;
        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return $footer;
        $legal = '';
        $quick = '';
        $pages = [
            'gizlilik-politikasi' => 'Privacy Policy',
            'cerez-politikasi-ab' => 'Cookie Policy',
            'kullanim-kosullari' => 'Terms and Conditions',
            'hakkimizda' => 'About Us',
            'iletisim' => 'Contact',
        ];
        foreach ($pages as $slug => $label) {
            $source = get_page_by_path($slug, OBJECT, 'page');
            $id = $source ? (int) pll_get_post($source->ID, 'en') : 0;
            $page = $id ? get_post($id) : null;
            if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
                || !empty($page->post_password) || pll_get_post_language($id, 'slug') !== 'en') continue;
            $url = get_permalink($id);
            if (!is_string($url) || strpos($url, $base.'/en/') !== 0) continue;
            $link = '<li><a href="'.esc_url($url).'">'.esc_html($label).'</a></li>';
            if ($slug === 'hakkimizda' || $slug === 'iletisim') $quick .= $link;
            else $legal .= $link;
        }
        $nav = self::element($footer,'nav','aria-label="Quick links"');
        if (!$nav) return $footer;
        $links = preg_replace_callback('~</ul>~',static function () use ($quick) { return $quick.'</ul>'; },$nav['text'],1);
        $footer = substr_replace($footer,$links,$nav['start'],strlen($nav['text']));
        if (!$legal) return $footer;
        return preg_replace_callback('~</div>(\s*<nav\s+aria-label="Quick links")~',
            static function ($m) use ($legal) {
                return '<div class="hmth-footer-legal"><h3>Legal Information</h3><ul>'.$legal.'</ul></div></div>'.$m[1];
            },$footer,1);
    }

    private static function consent($html) {
        $labels = [
            'Onayı Yönet'=>'Manage consent', 'İzinleri yönet'=>'Manage consent',
            'Kabul et'=>'Accept', 'Reddet'=>'Deny',
            'Tercihleri görüntüle'=>'View preferences', 'Tercihleri kaydet'=>'Save preferences',
            'Fonksiyonel'=>'Functional', 'Tercihler'=>'Preferences',
            'İstatistik'=>'Statistics', 'Pazarlama'=>'Marketing', 'Her zaman aktif'=>'Always active',
            'En iyi deneyimleri sunmak için, cihaz bilgilerini saklamak ve/veya bunlara erişmek amacıyla çerezler gibi teknolojiler kullanıyoruz. Bu teknolojilere izin vermek, bu sitedeki tarama davranışı veya benzersiz kimlikler gibi verileri işlememize izin verecektir. Onay vermemek veya onayı geri çekmek, belirli özellikleri ve işlevleri olumsuz etkileyebilir.'
                =>'We use technologies such as cookies to store or access device information. Consenting lets us process data such as browsing behaviour or unique identifiers on this site. Refusing or withdrawing consent may affect certain features and functions.',
            'Teknik depolama veya erişim, abone veya kullanıcı tarafından açıkça talep edilen belirli bir hizmetin kullanılmasını sağlamak veya bir elektronik iletişim ağı üzerinden bir iletişimin iletimini gerçekleştirmek amacıyla meşru bir amaç için kesinlikle gereklidir.'
                =>'Technical storage or access is strictly necessary to enable a service explicitly requested by the subscriber or user, or solely to transmit a communication over an electronic communications network.',
            'Teknik depolama veya erişim, abone veya kullanıcı tarafından talep edilmeyen tercihlerin saklanmasının meşru amacı için gereklidir.'
                =>'Technical storage or access is necessary to store preferences that the subscriber or user has not requested.',
            'Sadece istatistiksel amaçlar için kullanılan teknik depolama veya erişim.'
                =>'Technical storage or access used exclusively for statistical purposes.',
            'Sadece anonim istatistiksel amaçlar için kullanılan teknik depolama veya erişim. Mahkeme celbi, İnternet Hizmet Sağlayıcınızın gönüllü uyumu veya üçüncü bir taraftan ek kayıtlar olmadan, yalnızca bu amaçla saklanan veya alınan bilgiler genellikle kimliğinizi belirlemek için kullanılamaz.'
                =>'Technical storage or access used exclusively for anonymous statistics. Without a subpoena, voluntary compliance by your Internet Service Provider or additional records from a third party, information stored or retrieved for this purpose alone generally cannot identify you.',
            'Teknik depolama veya erişim, reklam göndermek için kullanıcı profilleri oluşturmak veya benzer pazarlama amaçları için kullanıcıyı bir web sitesinde veya birkaç web sitesinde izlemek için gereklidir.'
                =>'Technical storage or access is required to create user profiles for advertising or to track the user across one or more websites for similar marketing purposes.',
        ];
        return preg_replace_callback('~>([^<>]+)<~u',static function ($m) use ($labels) {
            $key = trim($m[1]);
            return isset($labels[$key]) ? '>'.esc_html($labels[$key]).'<' : $m[0];
        },$html) ?? $html;
    }
}
