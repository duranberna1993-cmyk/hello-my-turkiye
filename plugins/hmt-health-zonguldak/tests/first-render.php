<?php
// Run after loading WordPress or its HTML Tag Processor with URL helpers.
require_once dirname(__DIR__) . '/first-render.php';
$check = static function ($condition, $name) {
    if (!$condition) {
        throw new RuntimeException($name);
    }
    echo 'PASS ', $name, PHP_EOL;
};
$before = '<!doctype html><html><head><title>SEO fixture</title></head><body class="page-id-6984">'
    . '<header class="hmtip__hero hmtmotion__cover"><img src="legacy.jpg" data-srcset="legacy.jpg" loading="lazy">'
    . '<div class="hmtmotion__covertext"><p>Legacy heading</p></div></header>'
    . '<section id="hmtip-topic-guide"><div><section>Legacy guide</section></div></section>'
    . '<section id="hmtip-district-guide"><h2 id="hmt-district-title" class="hmt-ds-motif" style="color:red">Legacy districts</h2><p>Legacy intro</p>';
foreach (array('Merkez','Karadeniz Ereğli','Çaycuma','Alaplı','Devrek','Gökçebey','Kilimli','Kozlu') as $district) {
    $before .= '<details class="hmtmotion__district-card"><summary><h3>' . $district . '</h3><p>Legacy district</p></summary>'
        . '<div class="hmtmotion__district-body"><div>Legacy detail</div></div></details>';
}
$before .= '</section><section id="hmtmotion-more-guides">Preserve navigation</section>'
    . '<footer>Preserve footer</footer><script id="hmt-health-zonguldak-js" src="health.js"></script>'
    . '<script id="hmt-shared-interactions" src="interactions.js"></script></body></html>';
$after = HMT_Zonguldak_Health_First_Render::apply($before);
$check(strpos($after, 'data-hmt-health-ssr="1"') !== false, 'server-render marker');
$check(strpos($after, 'Legacy') === false, 'legacy static markup replaced');
$check(strpos($after, 'hmt-health-zonguldak-js') === false && strpos($after, 'hmt-shared-interactions') !== false, 'legacy script removed and shared interactions retained');
$check(substr_count($after, 'hmt-health-district__emblem') === 8 && substr_count($after, 'hmt-health-faq-card') === 10,
    'eight native district disclosures and ten FAQ answers');
$check(strpos($after, 'hmt-health-related') < strpos($after, 'Preserve navigation')
    && strpos($after, 'Preserve navigation') < strpos($after, 'hmt-health-feature--bottom'), 'approved section order');
$check(strpos($after, '<title>SEO fixture</title>') !== false && strpos($after, '<footer>Preserve footer</footer>') !== false, 'head/footer unchanged');
$check(strpos($after, 'fetchpriority="high"') !== false && strpos($after, 'legacy.jpg') === false, 'hero first image and stale image state');
$check(HMT_Zonguldak_Health_First_Render::apply($after) === $after, 'idempotent');
$mismatch = str_replace('Kozlu', 'Unknown', $before);
$check(HMT_Zonguldak_Health_First_Render::apply($mismatch) === $mismatch, 'unknown district preserves fallback');
