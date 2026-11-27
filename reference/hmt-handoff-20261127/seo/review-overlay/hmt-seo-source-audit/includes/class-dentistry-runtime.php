<?php
/** Staging-only integration candidate. No option writes or approval UI. */
final class HMT_SEO_Dentistry_Runtime {
    const OPTION = 'hmt_seo_dentistry_atomic_review_v1';
    const CSS = [
        'hmt-central-core/modules/integrated-pilot/assets/motion-city.css',
        'hmt-central-core/modules/integrated-pilot/assets/province.css',
        'hmt-dentistry-zonguldak/assets/dentistry.css',
    ];
    public static function selected(array $p): bool {
        return in_array($p['canonical']??null,[
            'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry',
            'https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry',
        ],true);
    }
    private static function digest($s): bool {
        return is_string($s)&&preg_match('/\A[a-f0-9]{64}\z/',$s)===1;
    }
    /** Both independent approvals, paired evidence and exact installed style assets must agree. */
    public static function evidence(array $approval,array $review,array $p,string $pluginDir,int $now): ?array {
        if (!self::selected($p) || ($approval['city']??null)!=='zonguldak' || ($approval['topic']??null)!=='dentistry' || ($approval['status']??null)!=='approved_for_staging_trial' || ($review['status']??null)!=='approved_atomic_staging_trial') return null;
        if (!is_int($approval['approved_at']??null)||!is_int($approval['expires_at']??null)||$now<$approval['approved_at']||$now>=$approval['expires_at']) return null;
        if (!is_int($review['approved_at']??null)||!is_int($review['expires_at']??null)||$review['approved_at']<$approval['approved_at']||$now<$review['approved_at']||$now>=$review['expires_at']||$review['expires_at']>$approval['expires_at']) return null;
        if (!self::digest($review['pair_approval_sha256']??null)||!hash_equals($review['pair_approval_sha256'],hash('sha256',serialize($approval)))) return null;
        $css=$review['css_sha256']??null;
        if (!is_array($css)||count($css)!==count(self::CSS)) return null;
        foreach(self::CSS as $rel) {
            $path=rtrim($pluginDir,'/').'/'.$rel;
            if (!self::digest($css[$rel]??null)||!is_file($path)||!is_readable($path)||!hash_equals($css[$rel],(string)hash_file('sha256',$path))) return null;
        }
        $urls=['tr'=>'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry','en'=>'https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry'];
        if (($p['hreflang']??null)!==$urls) return null;
        foreach($urls as $lang=>$url) {
            $r=$review['pages'][$lang]??null;$o=$approval['observations'][$lang]??null;
            if (!is_array($r)||!is_array($o)||($r['final_url']??null)!==$url||($o['final_url']??null)!==$url||($o['status']??null)!==200||($o['body_verified']??null)!==true) return null;
            foreach(['html_sha256','hero_sha256'] as $field) if (!self::digest($r[$field]??null)||($o[$field]??null)!==$r[$field]) return null;
            if (!self::digest($r['candidate_sha256']??null)||!is_array($r['schema_sha256']??null)) return null;
            $owners=array_keys($r['schema_sha256']);sort($owners);
            if ($owners!==($lang==='tr'?['legacy','rank','think']:['rank','think'])) return null;
            foreach($r['schema_sha256'] as $sha) if(!self::digest($sha)) return null;
            // Evidence records must cover all four widths; archive-only or partial asset runs are inadmissible.
            $views=$r['visual']??null;if (!is_array($views)||count($views)!==4) return null;
            foreach([320,390,768,1440] as $w) {
                $v=$views[$w]??null;
                if (!is_array($v)||($v['pass']??null)!==true||($v['missing_required_assets']??null)!==0||($v['visible_h1_count']??null)!==1||($v['tienne_loaded']??null)!==true||($v['horizontal_overflow']??null)!==0||!self::digest($v['evidence_sha256']??null)) return null;
            }
        }
        $lang=$p['lang']??'';$r=$review['pages'][$lang]??null;
        if (!is_array($r)||$p['canonical']!==($urls[$lang]??null)||($p['page_id']??null)!==($lang==='tr'?6984:6985)) return null;
        return $r+['purpose'=>'offline_review'];
    }
    public static function rewrite(string $html,array $p,array $e): string {
        try {
            require_once __DIR__.'/class-atomic-preview.php';
            $r=HMT_SEO_Dentistry_Atomic_Preview::review($html,$p,$e);
            if (($r['status']??null)!=='offline_preview_only'||!is_string($r['html']??null)||!self::digest($e['candidate_sha256']??null)||!hash_equals($e['candidate_sha256'],hash('sha256',$r['html']))) return $html;
            return $r['html'];
        } catch(Throwable $ex) {return $html;}
    }
}
