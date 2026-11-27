<?php
/** Offline review helper. Never register a WordPress hook with this class. */
require_once __DIR__.'/class-safe-head.php';
require_once __DIR__.'/class-visible-heading.php';
require_once __DIR__.'/class-dentistry-schema.php';
final class HMT_SEO_Dentistry_Atomic_Preview {
    public static function review(string $html, array $profile, array $evidence): array {
        $hold = static function(string $reason) use ($html): array {
            return ['status'=>'hold','reason'=>$reason,'html'=>$html];
        };
        $base='https://hellomyturkiye.com/hmt-test';
        $urls=['tr'=>$base.'/sehirler/zonguldak/?hmt_konu=dentistry','en'=>$base.'/en/cities/zonguldak/?hmt_konu=dentistry'];
        $ids=['tr'=>6984,'en'=>6985];
        $lang=$profile['lang']??null;
        if (!is_string($lang)||!isset($ids[$lang])||($profile['page_id']??null)!==$ids[$lang]||($profile['canonical']??null)!==$urls[$lang]||($profile['hreflang']??null)!==$urls) return $hold('scope');
        foreach (['title','description','cover'] as $field) if (!is_string($profile[$field]??null)||trim($profile[$field])==='') return $hold('profile');
        if (($evidence['purpose']??null)!=='offline_review'||!is_array($evidence['schema_sha256']??null)) return $hold('evidence');
        foreach (['html_sha256','hero_sha256'] as $field) if (!is_string($evidence[$field]??null)||!preg_match('/^[a-f0-9]{64}$/D',$evidence[$field])) return $hold('evidence_hash');
        if (!hash_equals($evidence['html_sha256'],hash('sha256',$html))) return $hold('fixture_changed');
        try {
            $head=HMT_SEO_Safe_Head::rewrite($html,$profile,$evidence['hero_sha256']);
            if (($head['status']??null)!=='candidate') return $hold('head:'.($head['reason']??'unknown'));
            $schema=HMT_SEO_Dentistry_Schema_Pilot::apply($head,$profile,$evidence['schema_sha256']);
            if (($schema['schema_status']??null)!=='candidate') return $hold('schema:'.($schema['schema_reason']??'scope'));
            $heading=HMT_SEO_Visible_Dentistry_Heading::apply($schema,$profile);
            if (($heading['heading_status']??null)!=='candidate') return $hold('heading:'.($heading['heading_reason']??'scope'));
            return ['status'=>'offline_preview_only','html'=>$heading['html'],'runtime_ready'=>false,'stages'=>['head','schema','heading']];
        } catch (Throwable $e) { return $hold('unexpected_error'); }
    }
}
