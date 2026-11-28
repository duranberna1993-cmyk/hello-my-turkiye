<?php
// Private PHP CLI helper. See CPANEL-CUTOVER.md before use.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
ini_set('log_errors', '0');

const STAGE_ROOT = '/home/hellomyt/public_html/hmt-test';
const OLD_BASE = 'https://hellomyturkiye.com/hmt-test';
const NEW_BASE = 'https://staging.hellomyturkiye.com';
const OPTIONS = ['home', 'siteurl', 'blog_public', 'rewrite_rules', 'permalink_structure', 'upload_url_path'];

function require_stage(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function options_from(mysqli $db, bool $lock = false): array {
    $names = "'" . implode("','", OPTIONS) . "'";
    $rows = $db->query("SELECT option_name, option_value FROM wpjm_options WHERE option_name IN ($names)" . ($lock ? ' FOR UPDATE' : ''));
    return array_column($rows->fetch_all(MYSQLI_ASSOC), 'option_value', 'option_name');
}

function address_is(array $rows, string $base): bool {
    return ($rows['home'] ?? null) === $base && ($rows['siteurl'] ?? null) === $base
        && ($rows['blog_public'] ?? null) === '0';
}

try {
    $mode = $argv[1] ?? '';
    $backup = realpath($argv[2] ?? '') ?: '';
    require_stage($argc === 3 && in_array($mode, ['snapshot', 'forward', 'restore', 'verify-old', 'verify-new'], true),
        'Beklenen işlem: snapshot, forward, restore, verify-old veya verify-new. İkinci argüman özel yedek dizini.');
    require_stage(str_starts_with($backup, '/home/hellomyt/hmt-stage-cutover.') && dirname($backup) === '/home/hellomyt'
        && (fileperms($backup) & 0777) === 0700, 'Geçerli 0700 geri dönüş dizini gerekli.');
    require_stage(realpath(STAGE_ROOT) === STAGE_ROOT && realpath(STAGE_ROOT . '/wp-config.php') === STAGE_ROOT . '/wp-config.php',
        'Belge kökü veya wp-config beklenen fiziksel konumda değil.');
    require __DIR__ . '/protected-preflight.php';
    [$config, $flags] = literalConfig(file_get_contents(STAGE_ROOT . '/wp-config.php'));
    require_stage($config['prefix'] === 'wpjm_' && !array_intersect($flags,
        ['WP_HOME', 'WP_SITEURL', 'COOKIE_DOMAIN', 'COOKIEPATH', 'SITECOOKIEPATH', 'ADMIN_COOKIE_PATH',
         'WP_CONTENT_DIR', 'WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR']), 'Tablo öneki veya adres, çerez ve dosya yolu sabitlerini inceleyin.');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli('localhost', $config['DB_USER'], $config['DB_PASSWORD'], $config['DB_NAME']);
    require_stage($db->query('SELECT DATABASE()')->fetch_row()[0] === 'hellomyt_hmttest', 'Staging veritabanı kimliği uyuşmadı.');
    $engine = $db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wpjm_options'")->fetch_row();
    require_stage(($engine[0] ?? '') === 'InnoDB', 'Adres çifti için InnoDB gerekli.');
    $savedPath = $backup . '/address-options.json';
    $rows = options_from($db);
    if ($mode === 'snapshot') {
        require_stage(address_is($rows, OLD_BASE), 'Eski adres çifti ve blog_public=0 bekleniyor.');
        require_stage(in_array($rows['upload_url_path'] ?? '', ['', NEW_BASE . '/wp-content/uploads'], true)
            && !str_contains($rows['rewrite_rules'] ?? '', '/hmt-test')
            && !str_contains($rows['permalink_structure'] ?? '', '/hmt-test'),
            'Adres içeren ek seçenekler ayrı değerlendirme gerektiriyor.');
        umask(0077);
        $data = json_encode($rows, JSON_THROW_ON_ERROR);
        $file = fopen($savedPath, 'xb');
        require_stage($file !== false && fwrite($file, $data) === strlen($data) && fclose($file), 'Seçenek yedeği yazılamadı.');
        echo "Seçenek yedeği hazır.\n";
        exit;
    }
    require_stage(realpath($savedPath) === $savedPath && (fileperms($savedPath) & 0777) === 0600, 'Özel seçenek yedeği eksik.');
    $saved = json_decode(file_get_contents($savedPath), true, 512, JSON_THROW_ON_ERROR);
    require_stage(is_array($saved) && address_is($saved, OLD_BASE), 'Seçenek yedeği geçersiz.');
    $target = in_array($mode, ['forward', 'verify-new'], true) ? NEW_BASE : OLD_BASE;
    if (in_array($mode, ['forward', 'restore'], true)) {
        $db->begin_transaction();
        try {
            $locked = options_from($db, true);
            $from = $mode === 'forward' ? OLD_BASE : NEW_BASE;
            require_stage(address_is($locked, $from) || ($mode === 'restore' && address_is($locked, OLD_BASE)),
                'Adres seçeneği çifti beklenen başlangıç durumunda değil.');
            $comparison = $locked;
            $comparison['home'] = $comparison['siteurl'] = OLD_BASE;
            ksort($comparison);
            ksort($saved);
            require_stage($mode === 'restore' || $comparison === $saved, 'Yedekten sonra ilgili seçenekler değişmiş.');
            if (address_is($locked, $from)) {
                $statement = $db->prepare("UPDATE wpjm_options SET option_value=? WHERE option_name IN ('home','siteurl') AND BINARY option_value=?");
                $statement->bind_param('ss', $target, $from);
                $statement->execute();
                require_stage($statement->affected_rows === 2 && address_is(options_from($db), $target), 'Adres çifti doğrulanamadı.');
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollback();
            throw $error;
        }
    }
    require_stage(address_is(options_from($db), $target), 'Veritabanında hedef adres veya noindex eşleşmedi.');
    $db->close();

    // WordPress Core only. Staging-scoped drop-in may load via wp_start_object_cache().
    // Run only after confirming the active cache namespace is isolated from production.
    define('SHORTINIT', true);
    define('WP_USE_THEMES', false);
    $url = parse_url($target);
    $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = $url['host'];
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = ($url['path'] ?? '') . '/';
    require STAGE_ROOT . '/wp-load.php';
    require_stage(DB_NAME === 'hellomyt_hmttest' && $wpdb->options === 'wpjm_options'
        && $wpdb->get_var('SELECT DATABASE()') === 'hellomyt_hmttest',
        'WordPress önbellek işlemi için DB kimliği uyuşmadı.');
    foreach (['alloptions', 'notoptions', 'home', 'siteurl'] as $key) {
        wp_cache_delete($key, 'options');
    }
    require_stage(get_option('home') === $target && get_option('siteurl') === $target && (string) get_option('blog_public') === '0',
        'WordPress çekirdek seçenekleri ile ham kayıtlar uyuşmadı.');
    echo "Adres çifti ve blog_public=0 doğrulandı.\n";
} catch (Throwable $error) {
    $message = get_class($error) === RuntimeException::class ? $error->getMessage() : 'İşlem güvenle kesildi. Ham seçenek durumunu kontrol edin.';
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}
