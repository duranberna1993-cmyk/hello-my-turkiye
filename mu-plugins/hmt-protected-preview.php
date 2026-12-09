<?php
/** Temporary staging review adapter. Never creates an application approval. */
if (!defined('ABSPATH')) exit;

final class HMT_Protected_Preview {
    const ORIGIN = 'https://hellomyturkiye.com/hmt-test';
    const NEW_ORIGIN = 'https://staging.hellomyturkiye.com';
    private const NEW_TICKET = 'hmt_candidate_preview_ticket_staging_v1';
    private const NEW_EVIDENCE = '/home/hellomyt/.hmt-staging-preview/dentistry.json';
    const PAGE = 'hmt-protected-preview';
    const TICKET = 'hmt_candidate_preview_ticket_v1';
    const TTL = 900;
    const ROOTS = [
        '/sehirler/zonguldak/' => 6984,
        '/en/cities/zonguldak/' => 6985,
    ];
    const PLUGINS = [
        'hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php' => 'hmt-zonguldak-home-refine/hmt-candidate.php',
        'hmt-central-banner/hmt-central-banner.php' => 'hmt-central-banner/hmt-candidate.php',
    ];
    const STYLES = [
        'hmt-motion-city' => 'hmt-central-core/modules/integrated-pilot/assets/motion-city.css',
        'hmt-integrated-pilot' => 'hmt-central-core/modules/integrated-pilot/assets/province.css',
        'hmt-dentistry-zonguldak' => 'hmt-dentistry-zonguldak/assets/dentistry.css',
    ];

    public static function boot(): void {
        $base = self::stagingBase();
        if ($base === null) return;
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_post_hmt_candidate_preview', [self::class, 'issue']);
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $path = explode('?', $uri, 2)[0];
        $prefix = $base === self::ORIGIN ? '/hmt-test' : '';
        $id = strpos($path, $prefix . '/') === 0 ? (self::ROOTS[substr($path, strlen($prefix))] ?? 0) : 0;
        $query = substr($uri, strlen($path));
        $privateRequest = preg_match('/\A\?(hmt_konu=dentistry&)?hmt_preview_request=[a-f0-9]{32}\z/D', $query);
        if (!array_key_exists('HTTP_X_HMT_PREVIEW', $_SERVER)) {
            if ($id && $privateRequest) {
                self::privateHeaders();
                header('X-HMT-Preview-Trace: mu-ticket-header-missing', true);
                self::reject();
            }
            return;
        }

        self::privateHeaders();
        header('X-HMT-Preview-Trace: mu-ticket-header-seen', true);
        $ticket = $_SERVER['HTTP_X_HMT_PREVIEW'];
        if (!$id || $privateRequest !== 1) self::reject();
        $home = strpos($query, '?hmt_konu=dentistry&') !== 0;
        $stored = get_transient(self::ticketKey($base));
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($ticket) || !preg_match('/\A[0-9a-f]{64}\z/D', $ticket)
            || !is_array($stored) || !is_int($stored['expires'] ?? null) || $stored['expires'] <= time()
            || !is_int($stored['user'] ?? null) || !is_string($stored['digest'] ?? null)
            || !hash_equals($stored['digest'], hash('sha256', $ticket))) self::reject();

        if ((defined('HMT_SEO_STAGING_APPLY') && HMT_SEO_STAGING_APPLY === true)
            || (defined('HMT_SEO_DENTISTRY_ATOMIC_APPLY') && HMT_SEO_DENTISTRY_ATOMIC_APPLY === true)) self::reject();
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
        // Remove the cache-only discriminator only after validating the preview ticket.
        $_SERVER['QUERY_STRING'] = $home ? '' : 'hmt_konu=dentistry';
        $uri = $path.($home ? '' : '?hmt_konu=dentistry');
        $_SERVER['REQUEST_URI'] = $uri;
        unset($_GET['hmt_preview_request'], $_REQUEST['hmt_preview_request']);
        header('X-HMT-Preview-Trace: ticket-valid', true);
        if ($home) {
            add_filter('option_active_plugins', [self::class, 'plugins']);
        }
        add_action('template_redirect', static function () use ($id, $uri, $home, $stored, $base) {
            if (!is_singular('page') || (int) get_queried_object_id() !== $id || is_user_logged_in()
                || !user_can($stored['user'], 'manage_options')) self::reject();
            self::privateHeaders();
            header('X-HMT-Preview-Trace: authorized-template', true);
            if ($home) {
                if (!function_exists('hmth_language') || !class_exists('HMT_Central_Banner_Pilot')) self::reject();
                self::captureHome($id === 6985 ? 'en' : 'tr', $base);
            } else {
                self::captureDentistry($id, $uri, $base);
            }
        }, -11000);
    }

    private static function stagingBase(): ?string {
        if (!is_ssl() || !defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest') return null;
        $bases = ['hellomyturkiye.com' => self::ORIGIN, 'staging.hellomyturkiye.com' => self::NEW_ORIGIN];
        $base = $bases[$_SERVER['HTTP_HOST'] ?? ''] ?? null;
        return $base !== null
            && rtrim((string) get_option('home'), '/') === $base
            && rtrim((string) get_option('siteurl'), '/') === $base ? $base : null;
    }

    private static function ticketKey(string $base): string {
        return $base === self::NEW_ORIGIN ? self::NEW_TICKET : self::TICKET;
    }

    private static function dentistryEvidence(string $base): ?array {
        if ($base === self::ORIGIN) {
            $file = __DIR__.'/hmt-preview-private/dentistry.php';
            $spec = is_readable($file) ? require $file : null;
            return is_array($spec) ? $spec : null;
        }
        $path = self::NEW_EVIDENCE;
        $dir = dirname($path);
        if (realpath($path) !== $path || !is_file($path) || !is_readable($path)
            || (fileperms($dir) & 0777) !== 0700 || (fileperms($path) & 0777) !== 0600
            || fileowner($dir) !== fileowner(__FILE__) || fileowner($path) !== fileowner(__FILE__)
            || filesize($path) > 16384) return null;
        $raw = file_get_contents($path);
        if (!is_string($raw)) return null;
        $spec = json_decode($raw, true, 32);
        return is_array($spec) && ($spec['base'] ?? null) === $base ? $spec : null;
    }

    public static function plugins(array $active): array {
        foreach (self::PLUGINS as $before => $candidate) {
            $index = array_search($before, $active, true);
            if ($index === false || !is_file(WP_PLUGIN_DIR.'/'.$candidate)) self::reject();
            $active[$index] = $candidate;
        }
        return $active;
    }

    private static function privateHeaders(): void {
        nocache_headers();
        header('X-LiteSpeed-Cache-Control: no-cache', true);
        header('Cache-Control: private, no-store, max-age=0', true);
        header('Vary: X-HMT-Preview, X-HMT-Preview-Probe', false);
        header('X-Robots-Tag: noindex, nofollow', true);
        header('Referrer-Policy: no-referrer', true);
    }

    private static function reject(): void {
        self::privateHeaders();
        status_header(403);
        exit('Staging candidate preview unavailable.');
    }

    private static function captureHome(string $lang, string $base): void {
        ob_start(static function ($body, $phase) use ($lang, $base) {
            if (($phase & PHP_OUTPUT_HANDLER_START) && ($phase & PHP_OUTPUT_HANDLER_FINAL) && http_response_code() === 200
                && strpos($body, 'id="hmth-home-faq"') !== false && strpos($body, 'hmth-home-preview.css') !== false
                && strpos($body, 'class="hmt-hero-login"') !== false) {
                if (!headers_sent()) header('X-HMT-Preview-State: home', true);
                return self::presentation($body, $lang, $base);
            } elseif (!headers_sent()) {
                header('X-HMT-Preview-State: home-hold', true);
            }
            return $body;
        });
    }

    private static function captureDentistry(int $id, string $uri, string $base): void {
        $seo = __DIR__.'/hmt-preview-private';
        if (!class_exists('HMT_SEO_Profile_Resolver') || class_exists('HMT_Topic_SEO_Owner')
            || !is_readable($seo.'/class-atomic-preview.php')) self::reject();
        $spec = self::dentistryEvidence($base);
        if (!is_array($spec['observations'] ?? null)) {
            header('X-HMT-Preview-State: dentistry-evidence-hold', true);
            self::reject();
        }
        $resolved = HMT_SEO_Profile_Resolver::resolve($base, $id, $uri, $spec['observations']);
        if (($resolved['status'] ?? '') !== 'candidate_only') {
            header('X-HMT-Preview-State: resolver-hold', true);
            return;
        }
        $lang = $resolved['lang'];
        $profile = $resolved['profiles'][$lang] + ['lang'=>$lang];
        $evidence = $spec['evidence'][$lang] ?? null;
        if (!is_array($evidence)) {
            header('X-HMT-Preview-State: dentistry-evidence-hold', true);
            self::reject();
        }
        require_once $seo.'/class-atomic-preview.php';

        ob_start(static function ($body, $phase) use ($profile, $evidence, $lang, $base) {
            if (!(($phase & PHP_OUTPUT_HANDLER_START) && ($phase & PHP_OUTPUT_HANDLER_FINAL)) || http_response_code() !== 200 || headers_sent()) return $body;
            $result = HMT_SEO_Dentistry_Atomic_Preview::review($body, $profile, $evidence, $base);
            if (($result['status'] ?? '') !== 'offline_preview_only') {
                $reason = $result['reason'] ?? '';
                $state = $reason === 'fixture_changed' ? 'dentistry-source-hash-hold' : 'dentistry-hold';
                header('X-HMT-Preview-State: '.$state, true);
                return $body;
            }
            $out = self::dentistryStyles($result['html'], $lang);
            if ($out === null) {
                header('X-HMT-Preview-State: dentistry-styles-hold', true);
                return $body;
            }
            header('X-HMT-Preview-State: dentistry', true);
            return self::presentation($out, $lang, $base);
        });
    }

    private static function presentation(string $html, string $lang, string $base): string {
        if ($lang !== 'en') return $html;
        require_once __DIR__.'/hmt-preview-private/province-language.php';
        return HMT_Province_Preview_Language::apply($html, $lang, $base);
    }

    private static function dentistryStyles(string $html, string $lang): ?string {
        $headEnd = stripos($html, '</head>');
        if ($headEnd === false) return null;
        $head = substr($html, 0, $headEnd);
        foreach (self::STYLES as $handle => $path) {
            // The current English Core renderer does not enqueue the TR-specific sheet.
            if ($lang === 'en' && $handle === 'hmt-dentistry-zonguldak') continue;
            $variant = substr($path, 0, -4).'-hmt-preview.css';
            if (!is_file(WP_PLUGIN_DIR.'/'.$variant)) return null;
            $pattern = '~(<link\b[^>]*\bid=(["\x27])'.preg_quote($handle.'-css', '~').'\2[^>]*>)~i';
            $changed = false;
            $head = preg_replace_callback($pattern, static function ($m) use ($path, $variant, &$changed) {
                $original = '/wp-content/plugins/'.$path;
                if (substr_count($m[1], $original) !== 1) return $m[1];
                $changed = true;
                return str_replace($original, '/wp-content/plugins/'.$variant, $m[1]);
            }, $head, 1);
            if (!$changed || $head === null) return null;
        }
        return $head.substr($html, $headEnd);
    }

    public static function menu(): void {
        add_management_page('HMT Aday Önizlemesi', 'HMT Aday Önizlemesi', 'manage_options', self::PAGE, static function () {
            if (!current_user_can('manage_options')) wp_die('Yetki gerekli.');
            echo '<div class="wrap"><h1>HMT Aday Önizlemesi</h1><p>Yalnız dört Zonguldak hedefi, 15 dakika. Kalıcı SEO onayı oluşturulmaz.</p>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmt_candidate_preview">';
            wp_nonce_field('hmt_candidate_preview');
            echo '<button class="button button-primary" name="operation" value="issue">Önizleme anahtarı oluştur</button> ';
            echo '<button class="button" name="operation" value="revoke">Önizleme anahtarını iptal et</button></form></div>';
        });
    }

    public static function issue(): void {
        $base = self::stagingBase();
        if ($base === null || !current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') self::reject();
        check_admin_referer('hmt_candidate_preview');
        self::privateHeaders();
        $operation = $_POST['operation'] ?? '';
        if ($operation === 'revoke') {
            delete_transient(self::ticketKey($base));
            wp_die('Önizleme anahtarı kaldırıldı.', '', ['response'=>200]);
        }
        if ($operation !== 'issue') self::reject();
        foreach (self::PLUGINS as $file) {
            if (!is_readable(WP_PLUGIN_DIR.'/'.$file)) wp_die('Önizleme dosyaları eksik.');
        }
        if ((defined('HMT_SEO_STAGING_APPLY') && HMT_SEO_STAGING_APPLY === true)
            || (defined('HMT_SEO_DENTISTRY_ATOMIC_APPLY') && HMT_SEO_DENTISTRY_ATOMIC_APPLY === true))
            wp_die('Bu inceleme için uygulama bayrakları kapalı olmalıdır.');
        $ticket = bin2hex(random_bytes(32));
        if (!set_transient(self::ticketKey($base), ['digest'=>hash('sha256',$ticket), 'user'=>get_current_user_id(),
            'expires'=>time()+self::TTL], self::TTL)) wp_die('Önizleme anahtarı kaydedilemedi.');
        wp_die('<p>Bu anahtarı yalnız yerel Terminal oturumunda kullanın.</p><code>'.esc_html($ticket).'</code>', 'Geçici önizleme', ['response'=>200]);
    }
}
HMT_Protected_Preview::boot();
