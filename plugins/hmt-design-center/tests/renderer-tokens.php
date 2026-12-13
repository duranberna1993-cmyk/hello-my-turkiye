<?php
/**
 * Focused safety checks for assets/renderer-tokens.css.
 *
 * The bridge may only re-declare existing custom properties, only under
 * body.hmt-dc-tokens, and may only read the 15 tokens emitted by the Design
 * Center. It must not contain layout or content rules.
 *
 *   php plugins/hmt-design-center/tests/renderer-tokens.php
 */
define('ABSPATH', __DIR__);

$root = dirname(__DIR__, 3);
$bridge_path = __DIR__ . '/../assets/renderer-tokens.css';
$allowed_tokens = array(
    'accent', 'accent-hover', 'rgb', 'paper', 'intro', 'card', 'ink', 'border',
    'corner', 'texture', 'radius', 'gutter', 'mobile-gutter', 'text-size', 'shadow',
);

$failures = 0;
function check($name, $ok, $detail = '') {
    global $failures;
    if ($ok) { echo "PASS {$name}\n"; return; }
    $failures++;
    echo "FAIL {$name}" . ($detail !== '' ? ': ' . $detail : '') . "\n";
}

$css = is_readable($bridge_path) ? file_get_contents($bridge_path) : '';
check('bridge file readable', is_string($css) && trim($css) !== '');
$css = preg_replace('!/\*.*?\*/!s', '', (string) $css);

// Collect every other source file so a mapped property must already exist.
// Only the plugin families that own the mapped renderers are scanned.
$sources = '';
$families = array(
    'hmt-design-center', 'hmt-central-registry', 'hmt-central-core',
    'hmt-health-zonguldak', 'hmt-medical-zonguldak', 'hmt-pharmacies-zonguldak',
    'hmt-private-clinics-zonguldak', 'hmt-dentistry-zonguldak', 'hmt-psychology-zonguldak',
    'hmt-opticians-zonguldak', 'hmt-hearing-aids-zonguldak', 'hmt-zonguldak-tarih-veri',
    'hmt-economy-zonguldak', 'hmt-municipality-zonguldak', 'hmt-sports-zonguldak',
    'hmt-about-editorial', 'hmt-events-editorial-only', 'hmt-zonguldak-egitim',
    'hmt-zonguldak-egitim-editorial', 'hmt-shopping-native-bridge',
);
foreach ($families as $family) {
    $path = $root . '/plugins/' . $family;
    if (!is_dir($path)) { continue; }
    $dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($dir as $file) {
        if (!$file->isFile()) { continue; }
        $source_path = $file->getPathname();
        if ($source_path === $bridge_path) { continue; }
        if (!preg_match('/\.(css|php|js)$/', $source_path)) { continue; }
        $sources .= file_get_contents($source_path) . "\n";
    }
}

preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $blocks, PREG_SET_ORDER);
check('bridge has rules', count($blocks) > 0);
$declarations = 0;
foreach ($blocks as $block) {
    $selector = trim($block[1]);
    check('selector scoped: ' . $selector, strpos($selector, 'body.hmt-dc-tokens') === 0, 'must start with body.hmt-dc-tokens');
    check('selector has no at-rule or nesting: ' . $selector, strpos($selector, '@') === false && strpos($selector, 'body.hmt-dc-tokens') === 0);
    foreach (explode(';', $block[2]) as $declaration) {
        $declaration = trim($declaration);
        if ($declaration === '') { continue; }
        $declarations++;
        check('custom property only: ' . $declaration, (bool) preg_match('/^(--[a-z0-9-]+)\s*:\s*(.+)$/s', $declaration, $dm), 'non custom property');
        if (!$dm) { continue; }
        $name = $dm[1];
        $value = $dm[2];
        check('property consumed by a renderer: ' . $name, (bool) preg_match('/var\(\s*' . preg_quote($name, '/') . '\s*[,)]/', $sources), 'declared but never read with var()');
        preg_match_all('/var\(--hmt-dc-([a-z0-9-]+)/', $value, $tm);
        foreach ($tm[1] as $token) {
            check('token allowed: ' . $token, in_array($token, $allowed_tokens, true));
        }
        check('no nested var outside tokens: ' . $name, !preg_match('/var\(--(?!hmt-dc-)/', $value));
    }
}
check('bridge declares properties', $declarations > 0);
echo 'Summary: ' . count($blocks) . " rules, {$declarations} declarations\n";
exit($failures === 0 ? 0 : 1);
