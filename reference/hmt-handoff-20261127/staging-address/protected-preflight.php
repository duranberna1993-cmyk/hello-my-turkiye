<?php
// Run via PHP CLI from a private path. Never execute wp-config.php or bootstrap WordPress.
function literalConfig(string $source): array {
    $tokens = array_values(array_filter(token_get_all($source), static function ($token) {
        return !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
    }));
    $values = [];
    $names = ['DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST'];
    $flags = ['WP_HOME', 'WP_SITEURL', 'COOKIE_DOMAIN', 'COOKIEPATH', 'SITECOOKIEPATH',
        'ADMIN_COOKIE_PATH', 'WP_CONTENT_DIR', 'WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR',
        'WP_CACHE', 'MULTISITE', 'SUNRISE', 'WP_ALLOW_MULTISITE'];
    $seen = [];
    $string = static function ($token): ?string {
        if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING || $token[1][0] !== "'") {
            return null;
        }
        return strtr(substr($token[1], 1, -1), ["\\'" => "'", "\\\\" => "\\"]);
    };
    foreach ($tokens as $i => $token) {
        if (!is_array($token)) {
            continue;
        }
        if ($token[0] === T_STRING && strtolower($token[1]) === 'define' && ($tokens[$i + 1] ?? null) === '(') {
            $key = $string($tokens[$i + 2] ?? null);
            if ($key === null) {
                throw new RuntimeException('Unsupported dynamic or double-quoted constant name.');
            }
            if (in_array($key, $flags, true)) {
                $seen[$key] = true;
            }
            if (!in_array($key, $names, true)) {
                continue;
            }
            $value = $string($tokens[$i + 4] ?? null);
            if (isset($values[$key]) || $value === null || ($tokens[$i + 3] ?? null) !== ','
                || ($tokens[$i + 5] ?? null) !== ')' || ($tokens[$i + 6] ?? null) !== ';') {
                throw new RuntimeException('Database configuration is not a unique literal.');
            }
            $values[$key] = $value;
        }
        if ($token[0] === T_VARIABLE && $token[1] === '$table_prefix') {
            $value = $string($tokens[$i + 2] ?? null);
            if (isset($values['prefix']) || $value === null || ($tokens[$i + 1] ?? null) !== '='
                || ($tokens[$i + 3] ?? null) !== ';') {
                throw new RuntimeException('Table prefix is not a unique literal.');
            }
            $values['prefix'] = $value;
        }
    }
    if (count($values) !== 5 || $values['DB_NAME'] !== 'hellomyt_hmttest'
        || $values['DB_HOST'] !== 'localhost' || !preg_match('/\A[A-Za-z0-9_]+\z/D', $values['prefix'])
        || isset($seen['MULTISITE']) || isset($seen['SUNRISE'])) {
        throw new RuntimeException('Unexpected staging database, local DB host, prefix or topology.');
    }
    return [$values, array_keys($seen)];
}

function observeStaging(string $expected, string $manifestPath): array {
    $root = realpath($expected);
    $suffix = '/public_html/hmt-test';
    if (!$root || substr($root, -strlen($suffix)) !== $suffix) {
        throw new RuntimeException('Unexpected staging document root.');
    }
    $config = $root . '/wp-config.php';
    if (realpath($config) !== $config || !is_readable($config) || filesize($config) > 262144) {
        throw new RuntimeException('Missing, linked or oversized configuration.');
    }
    [$configValues, $flags] = literalConfig(file_get_contents($config));
    $table = $configValues['prefix'] . 'options';
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('PHP CLI mysqli is unavailable.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $db = new mysqli('localhost', $configValues['DB_USER'], $configValues['DB_PASSWORD'], $configValues['DB_NAME']);
        if ($db->query('SELECT DATABASE()')->fetch_row()[0] !== $configValues['DB_NAME']) {
            throw new RuntimeException('Connected database differs from staging.');
        }
        $db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $rows = $db->query("SELECT option_name, option_value FROM `$table` WHERE option_name IN ('home','siteurl','active_plugins','blog_public','stylesheet','template','upload_url_path')");
            $options = [];
            while ($row = $rows->fetch_assoc()) {
                $options[$row['option_name']] = $row['option_value'];
            }
        } finally {
            $db->rollback();
            $db->close();
        }
    } catch (mysqli_sql_exception $error) {
        throw new RuntimeException('Read-only database inspection failed. No DB error details exported.');
    }
    $allowed = ['https://hellomyturkiye.com/hmt-test', 'https://staging.hellomyturkiye.com'];
    $installed = rtrim($options['home'] ?? '', '/');
    if (!in_array($installed, $allowed, true) || $installed !== rtrim($options['siteurl'] ?? '', '/')) {
        throw new RuntimeException('Stored addresses differ or are outside staging.');
    }

    $active = @unserialize($options['active_plugins'] ?? '', ['allowed_classes' => false]);
    if (!is_array($active)) {
        throw new RuntimeException('Could not decode registered active plugins.');
    }
    $pluginPattern = '~\A(?:[a-zA-Z0-9_.-]+/)*[a-zA-Z0-9_.-]+\.php\z~D';
    foreach ($active as $entry) {
        if (!is_string($entry) || !preg_match($pluginPattern, $entry) || strpos($entry, '..') !== false) {
            throw new RuntimeException('Unexpected active plugin path.');
        }
    }

    $content = $root . '/wp-content';
    $hashes = [];
    foreach (file($manifestPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (!preg_match('~\A[a-f0-9]{64}  (plugins/[a-zA-Z0-9_./-]+)\z~D', $line, $match)
            || strpos($match[1], '..') !== false) {
            throw new RuntimeException('Unexpected manifest entry.');
        }
        $path = $content . '/' . $match[1];
        $hashes[$match[1]] = realpath($path) === $path && is_file($path) && is_readable($path)
            ? hash_file('sha256', $path) : null;
    }
    return [
        'stored_address' => $installed,
        'table_prefix' => $configValues['prefix'],
        'registered_active_plugins' => $active,
        'declared_option_path_cache_flags' => $flags,
        'source_sha256' => $hashes,
        'wordpress_indexing_disabled' => ($options['blog_public'] ?? '') === '0',
        'upload_url_override_present' => !empty($options['upload_url_path']),
        'object_cache_file_present' => is_file($content . '/object-cache.php'),
        'advanced_cache_file_present' => is_file($content . '/advanced-cache.php'),
        'mu_plugin_directory_present' => is_dir($content . '/mu-plugins'),
        'runtime_effective_options_checked' => false,
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }
    ini_set('display_errors', '0');
    ini_set('log_errors', '0');
    try {
        if ($argc !== 3 || !is_readable($argv[2])) {
            throw new RuntimeException('Expected a staging root and a readable source manifest.');
        }
        echo json_encode(observeStaging($argv[1], $argv[2]), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
    } catch (Throwable $error) {
        $message = get_class($error) === RuntimeException::class ? $error->getMessage() : 'Preflight stopped safely.';
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}
