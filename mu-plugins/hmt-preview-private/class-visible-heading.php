<?php
/** Offline candidate only: not hooked; do not install or enable without visual acceptance. */
final class HMT_SEO_Visible_Dentistry_Heading {
    public static function apply(array $result, array $profile, string $base = 'https://hellomyturkiye.com/hmt-test'): array {
        if (($result['status'] ?? null) !== 'candidate' || !is_string($result['html'] ?? null)) return $result;
        if (!in_array($base, ['https://hellomyturkiye.com/hmt-test', 'https://staging.hellomyturkiye.com'], true)) return $result;
        $routes = [
            'tr' => [6984, $base.'/sehirler/zonguldak/?hmt_konu=dentistry', 'Zonguldak Diş Sağlığı ve Diş Klinikleri', 'Zonguldak Diş Sağlığı ve Diş Klinikleri'],
            'en' => [6985, $base.'/en/cities/zonguldak/?hmt_konu=dentistry', 'Dental Health', 'Dental Health in Zonguldak'],
        ];
        $route = $routes[$profile['lang'] ?? ''] ?? null;
        if (!$route || ($profile['page_id'] ?? null) !== $route[0] || ($profile['canonical'] ?? null) !== $route[1]) return $result;
        $html = $result['html'];
        $hold = static function($why) use ($result) { $result['heading_status']='hold'; $result['heading_reason']=$why; return $result; };
        if (preg_match_all('~<h1\b[^>]*>~i', $html)!==1) return $hold('unexpected_h1_count');
        // Remove only the exact empty Astra title wrapper, never arbitrary article markup.
        $astra='~<header class="entry-header ast-no-thumbnail">\s*<h1 class="entry-title" itemprop="headline">Zonguldak</h1>\s*</header>~';
        if (preg_match_all($astra,$html,$a,PREG_OFFSET_CAPTURE)!==1) return $hold('unexpected_astra_header');
        $pattern='~<header\b[^>]*class\s*=\s*(["\x27])[^"\x27]*\bhmtmotion__cover\b[^"\x27]*\1[^>]*>.*?</header\s*>~is';
        if (preg_match_all($pattern,$html,$m,PREG_OFFSET_CAPTURE)!==1) return $hold('unexpected_hero');
        [$hero,$offset]=$m[0][0];
        $old='<h2>'.$route[2].'</h2>';
        $owner='<div class="hmtmotion__covertext">';
        $pos=strpos($hero,$old); $parent=strpos($hero,$owner);
        if (substr_count($hero,$old)!==1 || preg_match_all('~<h2\b[^>]*>~i',$hero)!==1 || $parent===false || $pos===false || $parent>=$pos || strpos(substr($hero,$parent,$pos-$parent),'</div>')!==false) return $hold('unexpected_hero_heading');
        $new='<h1 class="hmt-seo-topic-heading">'.htmlspecialchars($route[3],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</h1>';
        $patches=[[$offset+$pos,strlen($old),$new],[$a[0][0][1],strlen($a[0][0][0]),'']];
        usort($patches,static function($x,$y){return $y[0]<=>$x[0];});
        foreach($patches as [$start,$len,$replacement]) $html=substr_replace($html,$replacement,$start,$len);
        if (preg_match_all('~<h1\b[^>]*>~i',$html)!==1) return $hold('final_h1_count');
        $result['html']=$html; $result['heading_status']='candidate'; return $result;
    }
}
