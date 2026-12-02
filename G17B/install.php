<?php

declare(strict_types=1);

$root = '/home/hellomyt/public_html/hmt-test';
$backupParent = '/home/hellomyt/hmt-g15-backups';
$backup = $argv[1] ?? '';
$editMode = $argv[2] ?? 'styles';
if (!in_array($editMode, ['styles', 'health', 'images', 'topic-cards', 'active-motifs'], true)) {
    throw new RuntimeException('Use styles, health, images, topic-cards or active-motifs mode.');
}
if (realpath(getcwd()) !== $root || !str_starts_with($backup, $backupParent . '/g17b-')
    || realpath($backupParent) !== $backupParent || realpath($backup) !== $backup
    || dirname($backup) !== $backupParent
    || ($editMode === 'styles' && !is_file($backup . '/staging-styles.php'))
) {
    throw new RuntimeException('Staging or backup preflight failed.');
}

$en = "function_exists('hmt_g17b_scope') && is_page(6985)";
$enPlaces = $en . " && (\$_GET['hmt_konu'] ?? null) === 'places'";
$footerGate = "if (!hmt_footer_bridge_target()) return;";
$ornamentGate = "if (!hmt_places_ornament_route()) return;";
$notesGate = "if (!hmt_places_two_notes_is_target()) { return; }";

$files = [
    'plugins/hmt-footer-bridge/hmt-footer-bridge.php' => [
        '33a629467ffe3be537ce3377f46c71b80443787b2e2402cd397bb8ad0d134e3f',
        "add_action('wp_head', static function(){\n    " . $footerGate,
        "add_action('wp_head', static function(){\n    if (!hmt_footer_bridge_target() && !($en)) return;",
    ],
    'plugins/hmt-design-center/legacy/ornament.php' => [
        'f1bc11c3f70e8be18e607795c90c79e2d82f4e629220f62711b7945df92167b1',
        "add_action('wp_head', function(){\n    " . $ornamentGate,
        "add_action('wp_head', function(){\n    if (!hmt_places_ornament_route() && !($enPlaces)) return;",
    ],
    'plugins/hmt-design-center/legacy/editorial.php' => [
        '0958118ef079617065fb81f78b540d80eebf17a3c2a289b4cf83dfec6c9c58c4',
        "add_action('wp_head', function () {\n    " . $notesGate,
        "add_action('wp_head', function () {\n    if (!hmt_places_two_notes_is_target() && !($enPlaces)) { return; }",
    ],
    'plugins/hmt-directorist-konu-senkronu/assets/all-businesses-zonguldak.css' => [
        'e35180fe05ea20e8bbb6a41d96784404af459010e9b72feb10afe88f88822711',
        'font-family:system-ui,-apple-system,Segoe UI,sans-serif',
        'font-family:Tienne,serif',
    ],
];

if ($editMode === 'active-motifs') {
    $files = array_filter($files, static fn ($path) => str_contains($path, '/hmt-design-center/legacy/'), ARRAY_FILTER_USE_KEY);
}

if ($editMode === 'health') {
    $files = [];
    $sources = [
        'dentistry' => '4308de24724f0729ba28784b0b3310c282944b3dd154c805b15f7e36181f1c42',
        'hearing-aids' => 'a7f312894b967ffb477ca35d81fb99a94c3f1fa5bb1d6f84ae60ec0acd47c30e',
        'opticians' => 'f38548d8dbf6650e3b37049a31770dfd8c473d1563f57a03c9aac7bf312950a0',
        'pharmacies' => 'c9d2b518e944ed5b4d5515dc49a8856b32fdc430b3885038bf9e8da401a2f648',
        'private-clinics' => '95dee9490dcc614bb6e96a51df69064fcb872426fe7d11ae76d51c4aed8c9850',
        'psychology' => '579aaac8d2ab76e7826cd0ad346d931e52e615e6e42de9be62c3f800805e72a5',
    ];
    foreach ($sources as $name => $hash) {
        $files["plugins/hmt-$name-zonguldak/first-render.json"] = [
            $hash,
            'https://hellomyturkiye.com/hmt-test/',
            'https://staging.hellomyturkiye.com/',
        ];
    }
}

if ($editMode === 'images') {
    $files = [
        'plugins/hmt-central-registry/includes/class-hmt-zonguldak-en-images.php' => [
            '223d2c706b7be7221d234e8955e263479f523cf46a940e56d5f047142f8ab0ce',
            "private const SITE = 'https://hellomyturkiye.com/hmt-test';",
            "private const SITE = 'https://staging.hellomyturkiye.com';",
        ],
    ];
}

if ($editMode === 'topic-cards') {
    $files = [
        'plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php' => [
            '61c856f1b28126fde68ab972431473670c397a7e3e2af988b062c175e86e71e2',
            <<<'OLD'
$cover = HMT_IP_Motion_City::approved_cover($city, $key, $lang);
                            if ($cover === '') { $cover = HMT_IP_Motion_City::topic_hero_url($city, $key, $lang); }
OLD,
            <<<'NEW'
$cover = HMT_IP_Motion_City::topic_hero_url($city, $key, $lang);
                            if ($cover === '') { $cover = HMT_IP_Motion_City::approved_cover($city, $key, $lang); }
NEW,
        ],
    ];
}

$candidates = [];
$installed = [];
try {
    foreach ($files as $relative => [$hash, $before, $after]) {
        $file = $root . '/wp-content/' . $relative;
        if (realpath($file) !== $file || (stat($file)['nlink'] ?? 0) !== 1
            || hash_file('sha256', $file) !== $hash
        ) {
            throw new RuntimeException("Unexpected installed source: $relative");
        }
        $source = file_get_contents($file);
        // Existing source indentation can be spaces or tabs. Keep its first line and match exactly one gate.
        $lines = preg_split('/\n[\t ]+/', $before, 2);
        if (count($lines) === 2 && !str_contains($source, $before)) {
            $pattern = '~' . preg_quote($lines[0], '~') . '\n[\t ]+' . preg_quote($lines[1], '~') . '~';
            $candidate = preg_replace_callback($pattern, static fn () => $after, $source, -1, $count);
        } else {
            $candidate = str_replace($before, $after, $source, $count);
        }
        $requiredCount = $editMode === 'health' ? (str_contains($relative, '/hmt-pharmacies-') ? 12 : 11) : 1;
        if ($count !== $requiredCount || !is_string($candidate) || $candidate === $source) {
            throw new RuntimeException("Edit point changed: $relative");
        }
        if ($editMode === 'health') {
            json_decode($candidate, true, 512, JSON_THROW_ON_ERROR);
        }
        if ($editMode === 'images') {
            $candidate = str_replace(
                <<<'OLD'
if (isset($rule['match_alt']) && $tags->get_attribute('alt') !== $rule['match_alt']) {
OLD,
                <<<'NEW'
$stableCard = ($rule['role'] ?? '') === 'card'
                    && count($images[$src]) === 1
                    && preg_match('~/zonguldak-business-art/zng-[0-9]{3}\\.webp$~D', $src);
                if (!$stableCard && isset($rule['match_alt']) && $tags->get_attribute('alt') !== $rule['match_alt']) {
NEW,
                $candidate,
                $identifierEdits
            );
            $candidate = str_replace(
                <<<'OLD'
$tags->set_attribute('src', self::CONTENT . $rule['to']);
OLD,
                <<<'NEW'
$tags->set_attribute('src', self::CONTENT . $rule['to']);
                $imagePath = realpath(WP_CONTENT_DIR . '/' . $rule['to']);
                $uploadRoot = realpath(WP_CONTENT_DIR . '/uploads');
                if ($imagePath && $uploadRoot && str_starts_with($imagePath, $uploadRoot . '/')) {
                    $size = wp_getimagesize($imagePath);
                    if ($size) {
                        $tags->set_attribute('width', (string) $size[0]);
                        $tags->set_attribute('height', (string) $size[1]);
                    }
                }
NEW,
                $candidate,
                $dimensionEdits
            );
            if ($identifierEdits !== 1 || $dimensionEdits !== 1) {
                throw new RuntimeException("Image edit points changed: $relative");
            }
        }
        $original = $backup . '/original/' . $relative;
        if (!is_dir(dirname($original)) && !mkdir(dirname($original), 0700, true)) {
            throw new RuntimeException("Could not create backup directory: $relative");
        }
        if (file_put_contents($original, $source) !== strlen($source)
            || hash_file('sha256', $original) !== $hash
        ) {
            throw new RuntimeException("Backup verification failed: $relative");
        }
        $candidates[$file] = [$candidate, $original, fileperms($file) & 0777];
    }

    if ($editMode === 'styles') {
        $plugin = $root . '/wp-content/mu-plugins/hmt-zonguldak-g17b.php';
        if (realpath(dirname($plugin)) !== dirname($plugin) || file_exists($plugin) || is_link($plugin)) {
            throw new RuntimeException('Unexpected target for the staging styles.');
        }
        $candidates = [$plugin => [file_get_contents($backup . '/staging-styles.php'), null, 0644]] + $candidates;
    }

    foreach ($candidates as $file => [$content, $original, $mode]) {
        $temp = tempnam(dirname($file), '.g17b-');
        $candidates[$file][3] = $temp;
        if (!$temp || file_put_contents($temp, $content) !== strlen($content)
            || !chmod($temp, $mode) || hash_file('sha256', $temp) !== hash('sha256', $content)
        ) {
            throw new RuntimeException("Candidate verification failed: $file");
        }
        if (str_ends_with($file, '.php')) {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp), $output, $status);
            if ($status !== 0) {
                throw new RuntimeException("PHP lint failed: $file");
            }
        }
    }
    // Publish the new gate before activating any EN style callbacks.
    foreach ($candidates as $file => [$content, $original, $mode, $temp]) {
        if (($original === null && (file_exists($file) || is_link($file)))
            || ($original !== null && (realpath($file) !== $file || (stat($file)['nlink'] ?? 0) !== 1
                || hash_file('sha256', $file) !== hash_file('sha256', $original)))
            || !rename($temp, $file)
        ) {
            throw new RuntimeException("Publish failed: $file");
        }
        $installed[] = $file;
        if (hash_file('sha256', $file) !== hash('sha256', $content)) {
            throw new RuntimeException("Installed hash differs: $file");
        }
        printf("%s %s\n", hash('sha256', $content), substr($file, strlen($root) + 1));
    }
    printf("G17B-%s PASS %s\n", strtoupper($editMode), $backup);
} catch (Throwable $error) {
    foreach (array_reverse($installed) as $file) {
        [$content, $original, $mode] = $candidates[$file];
        if (!is_file($file) || hash_file('sha256', $file) !== hash('sha256', $content)) {
            fwrite(STDERR, "Rollback blocked by concurrent change: $file\n");
            continue;
        }
        if ($original === null) {
            unlink($file);
        } else {
            $restore = tempnam(dirname($file), '.g17b-restore-');
            if (!$restore || !copy($original, $restore) || !chmod($restore, $mode) || !rename($restore, $file)) {
                fwrite(STDERR, "Rollback failed: $file\n");
            }
        }
    }
    throw $error;
} finally {
    foreach ($candidates as $candidate) {
        if (isset($candidate[3]) && is_file($candidate[3])) {
            unlink($candidate[3]);
        }
    }
}
