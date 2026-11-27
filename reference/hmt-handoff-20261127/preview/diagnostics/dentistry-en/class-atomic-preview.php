<?php
/**
 * Offline review helper. Never register a WordPress hook with this class.
 *
 * TR staging preview only. This is a narrow, evidence-bound replacement for
 * 83cb384's class-atomic-preview.php. It does not trust arbitrary HTML: every
 * non-dynamic byte is still compared with the approved 27 Nov fixture.
 *
 * The accepted differences are exactly the 15 fields proven by byte diffs:
 * 13 fixed-width third-party values, one exact LiteSpeed dummy-CSS link that
 * appears only in the PHP buffer, and the optional LiteSpeed footer comment.
 * The footer is appended after PHP by the web server, so its presence must not
 * be required by the output-buffer review.
 */
require_once __DIR__.'/class-safe-head.php';
require_once __DIR__.'/class-visible-heading.php';
require_once __DIR__.'/class-dentistry-schema.php';

final class HMT_SEO_Dentistry_Atomic_Preview
{
    /** Full browser fixture, including the 71-byte LiteSpeed footer. */
    private const TR_FULL_FIXTURE = 'c31ee0847856a88870d4bba5e88b41588fbf999aa67d26c7104b5bb1b483d636';

    /** Same fixture after removing the proven LiteSpeed footer. */
    private const TR_CORE_FIXTURE = '637b51a2663dba0f197fdee357f4bfc3910bbe68dbbc20b8d20bb0200743923a';

    private const TR_CORE_LENGTH = 422101;

    /** Exact raw PHP buffer that carries one injected LiteSpeed dummy-CSS link. */
    private const TR_RAW_LENGTH = 422315;

    /**
     * Exact 215-byte line injected into the PHP buffer at byte 11384. The
     * approved fixture has a two-byte blank line there; nothing else is changed.
     */
    private const DUMMY_CSS_LINE = "<link rel='stylesheet' id='litespeed-cache-dummy-css' href='https://hellomyturkiye.com/hmt-test/wp-content/plugins/litespeed-cache/assets/css/litespeed-dummy.css?ver=8159f8aeb1e577ac7cac1fa1e887da7f' media='all' />\n";
    private const DUMMY_CSS_OFFSET = 11384;

    /** Loaded-bytecode marker: proves this revision is in OPcache, not merely on disk. */
    private const REVISION = 'hmt-en-source-capture-20261127-1';

    /** One-shot diagnostic marker; created by install.sh, removed on first protected review. */
    private static $diagChecked = false;
    private static $diagEnabled = false;

    /** Temporary EN-only raw-body capture for byte-level diagnosis. Removed in the final EN patch. */
    private static $enRawChecked = false;
    private static $enRawEnabled = false;
    private static $enRawSeq = 0;
    private static $enRawName = '';
    private static $enRawHash = '';

    /**
     * Emits a header only for the one protected TR preview that consumes the
     * marker. It contains no preview ticket and is never sent to normal visitors.
     */
    private static function diag(string $stage, string $detail = ''): void
    {
        if (!self::$diagChecked) {
            self::$diagChecked = true;
            $marker = __DIR__.'/.hmt-dentistry-diag-once';
            if (is_file($marker) && !is_link($marker)) {
                self::$diagEnabled = true;
                @unlink($marker);
            }
        }
        if (!self::$diagEnabled || !defined('ABSPATH') || empty($_SERVER['HTTP_X_HMT_PREVIEW'])) {
            return;
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (strpos($uri, 'hmt_konu=dentistry') === false || headers_sent()) {
            return;
        }
        $value = 'rev='.self::REVISION
            .';stage='.$stage
            .(self::$enRawName === '' ? '' : ';enraw='.self::$enRawName.';enrawsha='.self::$enRawHash)
            .';n='.strlen(self::$diagHtml)
            .';sha='.hash('sha256', self::$diagHtml)
            .';loaded='.hash_file('sha256', __FILE__)
            .';file='.__FILE__
            .($detail === '' ? '' : ';'.$detail);
        header('X-HMT-Dentistry-Diag: '.substr($value, 0, 400), true);
    }

    /** Raw body retained only while the one-shot diagnostic header is active. */
    private static $diagHtml = '';

    /**
     * Temporary EN-only capture. Writes the exact byte string that enters the
     * EN hash gate to a private 0600 file outside the web root. No ticket,
     * URL, header or user data is written. TR output and the TR hash gate are
     * untouched by this method.
     */
    private static function captureEnRaw(string $html): void
    {
        if (!self::$enRawChecked) {
            self::$enRawChecked = true;
            $marker = __DIR__.'/.hmt-dentistry-en-raw-once';
            if (is_file($marker) && !is_link($marker) && @unlink($marker)) {
                self::$enRawEnabled = true;
            }
        }
        if (!self::$enRawEnabled || !defined('ABSPATH') || empty($_SERVER['HTTP_X_HMT_PREVIEW'])) {
            return;
        }
        $ticket = (string) $_SERVER['HTTP_X_HMT_PREVIEW'];
        if (preg_match('/\A[a-f0-9]{64}\z/D', $ticket) !== 1 || strpos($html, $ticket) !== false) {
            return;
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (strpos($uri, 'hmt_konu=dentistry') === false || strlen($html) > 2000000) {
            return;
        }
        self::$enRawSeq++;
        if (self::$enRawSeq > 5) {
            return;
        }

        // Exact private directory: the staging account home derived from
        // ABSPATH. Never fall back to an arbitrary environment directory.
        $root = realpath(rtrim(ABSPATH, '/'));
        $home = $root === false ? false : realpath(dirname(rtrim(ABSPATH, '/'), 2));
        if ($home === false || !is_dir($home) || !is_writable($home) || $home === $root
            || ($root !== false && strpos($home, rtrim($root, '/').'/') === 0)) {
            return;
        }

        $name = 'hmt-dentistry-en-raw-'.bin2hex(random_bytes(6)).'-'.self::$enRawSeq.'.html';
        $path = $home.'/'.$name;
        $oldUmask = umask(0077);
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            umask($oldUmask);
            return;
        }
        $length = strlen($html);
        $written = 0;
        $ok = true;
        try {
            while ($written < $length) {
                $count = @fwrite($handle, substr($html, $written));
                if ($count === false || $count === 0) {
                    $ok = false;
                    break;
                }
                $written += $count;
            }
            if ($ok && !@fflush($handle)) {
                $ok = false;
            }
        } finally {
            @fclose($handle);
            umask($oldUmask);
        }
        if (!$ok || $written !== $length) {
            @unlink($path);
            return;
        }
        clearstatcache(true, $path);
        $perms = @fileperms($path);
        if ($perms === false || ($perms & 0777) !== 0600) {
            @unlink($path);
            return;
        }
        self::$enRawName = $name;
        self::$enRawHash = hash('sha256', $html);
    }

    /**
     * Returns the source core that must match the approved fixture.
     * Returns null for any unexpected tail; only the exact PHP newline or the
     * exact server-added footer is accepted.
     */
    private static function trSourceCore(string $html): ?string
    {
        if (substr($html, -7) === '</html>') {
            self::diag('php-core', 'len='.strlen($html));
            return strlen($html) === self::TR_CORE_LENGTH ? $html : null;
        }
        if (substr($html, -8) === "</html>\n") {
            self::diag('php-raw-tail', 'len='.strlen($html));
            if (strlen($html) !== self::TR_RAW_LENGTH) {
                return null;
            }
            $core = substr($html, 0, -1);
            $line = self::DUMMY_CSS_LINE;
            if (substr_count($core, 'litespeed-cache-dummy-css') !== 1
                || substr_count($core, $line) !== 1
                || substr($core, self::DUMMY_CSS_OFFSET, strlen($line)) !== $line) {
                self::diag('dummy-css-mismatch');
                return null;
            }
            $core = substr_replace($core, " \n", self::DUMMY_CSS_OFFSET, strlen($line));
            return strlen($core) === self::TR_CORE_LENGTH ? $core : null;
        }
        // \z anchors the literal footer to the exact end of the body; no \A is
        // needed and the large HTML subject stays safely within PCRE limits.
        $pattern = '/\n\n\n<!-- Page cached by LiteSpeed Cache 7\.9\.4 on ([0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}) -->\z/D';
        if (preg_match($pattern, $html, $m) !== 1) {
            self::diag('bad-tail', 'len='.strlen($html));
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $m[1]);
        if (!$date || $date->format('Y-m-d H:i:s') !== $m[1]) {
            self::diag('bad-footer-date', $m[1]);
            return null;
        }
        $core = substr($html, 0, -strlen($m[0]));
        self::diag('browser-with-footer', 'len='.strlen($html));
        return strlen($core) === self::TR_CORE_LENGTH ? $core : null;
    }

    /** Strict fixture match with only the proven dynamic slots normalized. */
    private static function pinnedTrFixtureMatches(string $html, string $expected): bool
    {
        if ($expected !== self::TR_FULL_FIXTURE) {
            self::diag('bad-pin');
            return false;
        }
        $core = self::trSourceCore($html);
        if ($core === null) {
            return false;
        }

        // Offsets are byte offsets in the approved 422101-byte source core.
        $slots = [
            [105495, '1795749644', 'directorist'],
            [105717, '1795749644', 'directorist'],
            [105909, '1795749644', 'directorist'],
            [106121, '1795749644', 'directorist'],
            [106311, '1795749644', 'directorist'],
            [106509, '1795749644', 'directorist'],
            [106701, '1795749644', 'directorist'],
            [152796, '1795749599', 'cmplz-css'],
            [157107, '1795749644', 'directorist'],
            [167759, '1795749644', 'directorist'],
            [383321, '1795749644', 'directorist'],
            [415575, '19348', 'cmplz-banner'],
            [416310, '19348', 'cmplz-banner'],
        ];

        $copy = $core;
        $seen = [];
        foreach ($slots as [$offset, $original, $group]) {
            $length = strlen($original);
            $value = substr($core, $offset, $length);
            $pattern = $group === 'cmplz-banner' ? '/\A[0-9]{5}\z/D' : '/\A[1-9][0-9]{9}\z/D';
            if (preg_match($pattern, $value) !== 1) {
                self::diag('bad-slot', 'offset='.$offset);
                return false;
            }
            if (isset($seen[$group]) && $seen[$group] !== $value) {
                self::diag('slot-inconsistent', 'group='.$group);
                return false;
            }
            $seen[$group] = $value;
            $copy = substr_replace($copy, $original, $offset, $length);
        }

        $ok = hash_equals(self::TR_CORE_FIXTURE, hash('sha256', $copy));
        self::diag($ok ? 'normalized-ok' : 'normalized-fail');
        return $ok;
    }

    public static function review(string $html, array $profile, array $evidence): array
    {
        $hold = static function (string $reason) use ($html): array {
            return ['status' => 'hold', 'reason' => $reason, 'html' => $html];
        };
        $base = 'https://hellomyturkiye.com/hmt-test';
        $urls = [
            'tr' => $base.'/sehirler/zonguldak/?hmt_konu=dentistry',
            'en' => $base.'/en/cities/zonguldak/?hmt_konu=dentistry',
        ];
        $ids = ['tr' => 6984, 'en' => 6985];
        $lang = $profile['lang'] ?? null;
        if (!is_string($lang) || !isset($ids[$lang]) || ($profile['page_id'] ?? null) !== $ids[$lang]
            || ($profile['canonical'] ?? null) !== $urls[$lang] || ($profile['hreflang'] ?? null) !== $urls) {
            return $hold('scope');
        }
        foreach (['title', 'description', 'cover'] as $field) {
            if (!is_string($profile[$field] ?? null) || trim($profile[$field]) === '') {
                return $hold('profile');
            }
        }
        if (($evidence['purpose'] ?? null) !== 'offline_review' || !is_array($evidence['schema_sha256'] ?? null)) {
            return $hold('evidence');
        }
        foreach (['html_sha256', 'hero_sha256'] as $field) {
            if (!is_string($evidence[$field] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $evidence[$field])) {
                return $hold('evidence_hash');
            }
        }

        $isTr = $lang === 'tr';
        $isEn = $lang === 'en';
        if ($isTr) {
            self::$diagHtml = $html;
            self::diag('review-enter');
        }
        if ($isEn) {
            self::captureEnRaw($html);
            self::$diagHtml = $html;
            self::diag('review-enter-en');
        }
        if (!hash_equals($evidence['html_sha256'], hash('sha256', $html))
            && !($isTr && self::pinnedTrFixtureMatches($html, $evidence['html_sha256']))) {
            if ($isTr || $isEn) {
                self::diag('hold-fixture');
            }
            return $hold('fixture_changed');
        }
        if ($isTr || $isEn) {
            self::diag('hash-accepted');
        }
        try {
            $head = HMT_SEO_Safe_Head::rewrite($html, $profile, $evidence['hero_sha256']);
            if (($head['status'] ?? null) !== 'candidate') {
                return $hold('head:'.($head['reason'] ?? 'unknown'));
            }
            $schema = HMT_SEO_Dentistry_Schema_Pilot::apply($head, $profile, $evidence['schema_sha256']);
            if (($schema['schema_status'] ?? null) !== 'candidate') {
                return $hold('schema:'.($schema['schema_reason'] ?? 'scope'));
            }
            $heading = HMT_SEO_Visible_Dentistry_Heading::apply($schema, $profile);
            if (($heading['heading_status'] ?? null) !== 'candidate') {
                return $hold('heading:'.($heading['heading_reason'] ?? 'scope'));
            }
            return [
                'status' => 'offline_preview_only',
                'html' => $heading['html'],
                'runtime_ready' => false,
                'stages' => ['head', 'schema', 'heading'],
            ];
        } catch (Throwable $e) {
            return $hold('unexpected_error');
        }
    }
}
