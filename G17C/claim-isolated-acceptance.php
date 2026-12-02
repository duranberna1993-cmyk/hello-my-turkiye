<?php

declare(strict_types=1);

$root = '/home/hellomyt/public_html/hmt-test';
$origin = 'https://staging.hellomyturkiye.com';
$work = $argv[1] ?? '';
if (realpath(getcwd()) !== $root || !str_starts_with($work, '/home/hellomyt/hmt-g15-backups/g17c-claim.')
    || realpath($work) !== $work || !extension_loaded('curl')) {
    throw new RuntimeException('Staging path, evidence directory or PHP cURL unavailable.');
}
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
$_SERVER['HTTPS'] = 'on';
$_SERVER['REQUEST_URI'] = '/';
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
if (DB_NAME !== 'hellomyt_hmttest' || $GLOBALS['wpdb']->prefix !== 'wpjm_'
    || untrailingslashit(home_url()) !== $origin || (string) get_option('blog_public') !== '0'
    || !class_exists('HMT_Listing_Claims_100')
) {
    throw new RuntimeException('Staging database or ownership plugin verification failed.');
}

$claimSource = (new ReflectionClass('HMT_Listing_Claims_100'))->getFileName();
if (hash_file('sha256', $claimSource) !== 'dc5d61ef7c967ccf1bc5ae6d9a549c92ee4e6a28daa83df4355e219046d924a6') {
    throw new RuntimeException('Installed ownership source differs from the accepted v3 hash.');
}

add_filter('pre_wp_mail', '__return_true', PHP_INT_MAX);
$secret = bin2hex(random_bytes(24));
$marker = substr($secret, 0, 12);
$login = 'hmt_g17c_' . $marker;
$password = wp_generate_password(30, false);
$muDir = $root . '/wp-content/mu-plugins';
$mu = $muDir . '/hmt-g17c-claim-fixture.php';
if (realpath($muDir) !== $muDir || is_file($mu) || is_link($mu)) {
    throw new RuntimeException('Test interceptor target unavailable.');
}
$uid = 0;
$listing = 0;
$interceptorHash = '';
$failed = false;
$implementation = <<<'FIXTURE'
<?php
if (realpath(ABSPATH) !== '/home/hellomyt/public_html/hmt-test' || DB_NAME !== 'hellomyt_hmttest') {
    return;
}
$g17cToken = '__TOKEN__';
$g17cUser = __UID__;
$g17cLog = '__LOG__';
$g17cAuthorized = hash_equals($g17cToken, (string) ($_SERVER['HTTP_X_HMT_G17_FIXTURE'] ?? ''));
$g17cMode = $g17cAuthorized ? (string) ($_SERVER['HTTP_X_HMT_G17_CASE'] ?? '') : '';
if ($g17cAuthorized) {
    add_action('init', static function () {
        header('X-HMT-G17-Fixture-Guard: ready');
        header('X-HMT-G17-Fixture-Listing: ' . (get_post_type(__LISTING__) ?: 'missing') . '/' . (get_post_status(__LISTING__) ?: 'missing'));
    }, 1);
}
add_filter('pre_wp_mail', static function ($pre) use ($g17cAuthorized, $g17cUser, $g17cLog, $g17cMode) {
    if (!$g17cAuthorized && get_current_user_id() !== $g17cUser) {
        return $pre;
    }
    file_put_contents($g17cLog, ($g17cMode === 'mail-error' ? 'failed' : 'captured') . PHP_EOL, FILE_APPEND | LOCK_EX);
    return $g17cMode !== 'mail-error';
}, PHP_INT_MAX);
add_filter('wp_insert_post_empty_content', static function ($empty, array $post) use ($g17cMode, $g17cUser) {
    return $empty || ($g17cMode === 'save-error' && get_current_user_id() === $g17cUser
        && ($post['post_type'] ?? '') === 'hmt_owner_claim');
}, PHP_INT_MAX, 2);
FIXTURE;

$request = static function (string $path, ?array $data = null, bool $auth = true, string $case = '') use ($origin, $work, $secret): array {
    $headers = [];
    $ch = curl_init($origin . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 16,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT => 'HMT-G17C-fixture/1.0',
        CURLOPT_HEADERFUNCTION => static function ($connection, string $line) use (&$headers): int {
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $headers[strtolower($key)] = trim($value);
            }
            return strlen($line);
        },
        CURLOPT_HTTPHEADER => ["X-HMT-G17-Fixture: $secret", "X-HMT-G17-Case: $case"],
    ]);
    if ($auth) {
        curl_setopt($ch, CURLOPT_COOKIEFILE, $work . '/cookies');
        curl_setopt($ch, CURLOPT_COOKIEJAR, $work . '/cookies');
    }
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($auth) {
        curl_setopt($ch, CURLOPT_COOKIELIST, 'FLUSH');
    }
    curl_close($ch);
    if (!is_string($body) || $status === 503) {
        throw new RuntimeException("HTTP unavailable ($status). Remaining scenarios were not run.");
    }
    if (($headers['x-hmt-g17-fixture-guard'] ?? '') !== 'ready') {
        throw new RuntimeException("Mail capture guard was not confirmed (HTTP $status).");
    }
    sleep(5);
    return [$status, $body, $headers['location'] ?? '', $headers['x-hmt-g17-fixture-listing'] ?? ''];
};
$expect = static function (string $name, array $response, array $statuses, string $text = '') use (&$failed): void {
    $ok = in_array($response[0], $statuses, true) && ($text === '' || str_contains($response[1] . $response[2], $text));
    echo ($ok ? 'PASS ' : 'FAIL ') . "$name HTTP=" . $response[0] . PHP_EOL;
    $failed = $failed || !$ok;
};
$getFixtureClaims = static function (int $id, int $author): array {
    return get_posts([
        'post_type' => 'hmt_owner_claim',
        'post_status' => 'private',
        'author' => $author,
        'fields' => 'ids',
        'posts_per_page' => -1,
        'meta_key' => '_hmt_claim_listing_id',
        'meta_value' => $id,
        'suppress_filters' => true,
    ]);
};

try {
    $result = wp_insert_user([
        'user_login' => $login, 'user_pass' => $password, 'user_email' => $login . '@example.invalid',
        'display_name' => 'G17-C test fixture', 'role' => 'subscriber',
    ]);
    if (is_wp_error($result) || !$result) {
        throw new RuntimeException('Isolated subscriber creation failed.');
    }
    $uid = (int) $result;
    add_filter('wp_insert_post_data', static function (array $data, array $post) use ($marker): array {
        if (($post['post_type'] ?? '') === 'at_biz_dir'
            && ($post['post_name'] ?? '') === 'hmt-g17c-fixture-' . $marker
        ) {
            $data['post_status'] = 'publish';
        }
        return $data;
    }, PHP_INT_MAX, 2);
    $result = wp_insert_post([
        'post_type' => 'at_biz_dir', 'post_status' => 'publish', 'post_author' => $uid,
        'post_title' => 'G17-C automated test fixture ' . $marker, 'post_name' => 'hmt-g17c-fixture-' . $marker,
    ], true);
    if (is_wp_error($result) || !$result) {
        throw new RuntimeException('Isolated listing creation failed.');
    }
    $listing = (int) $result;
    if (get_post_type($listing) !== 'at_biz_dir' || get_post_status($listing) !== 'publish') {
        throw new RuntimeException('Isolated listing was not published. State: ' . get_post_status($listing));
    }
    $data = str_replace(['__TOKEN__', '__UID__', '__LOG__', '__LISTING__'], [$secret, (string) $uid, $work . '/mail-results', (string) $listing], $implementation);
    $temp = tempnam($muDir, '.g17c-claim-');
    if (!$temp || file_put_contents($temp, $data) !== strlen($data) || !chmod($temp, 0644)) {
        throw new RuntimeException('Test interceptor candidate creation failed.');
    }
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp), $lint, $exit);
    if ($exit || !rename($temp, $mu)) {
        unlink($temp);
        throw new RuntimeException('Test interceptor activation failed.');
    }
    $interceptorHash = hash('sha256', $data);

    $endpoint = '/wp-admin/admin-post.php';
    $claimPath = '/en/claim-your-business/?listing_id=' . $listing;
    $form = ['action' => 'hmt_claim_submit', 'listing_id' => $listing, 'claim_language' => 'en',
        'relation' => 'owner', 'phone' => '0000000000', 'evidence' => 'Automated, isolated G17-C test evidence.', 'declaration' => '1'];
    // Sign the disposable subscriber in through WordPress, then use its short-lived session over HTTPS.
    $cookies = [];
    add_action('set_auth_cookie', static function (string $value) use (&$cookies): void {
        $cookies[SECURE_AUTH_COOKIE] = $value;
    });
    add_action('set_logged_in_cookie', static function (string $value) use (&$cookies): void {
        $cookies[LOGGED_IN_COOKIE] = $value;
    });
    $signedIn = wp_signon(['user_login' => $login, 'user_password' => $password], true);
    if (is_wp_error($signedIn) || (int) $signedIn->ID !== $uid || count($cookies) !== 2) {
        throw new RuntimeException('Isolated WordPress sign-in did not create both session cookies.');
    }
    $jar = "# Netscape HTTP Cookie File\n";
    foreach ($cookies as $name => $value) {
        $jar .= "staging.hellomyturkiye.com\tFALSE\t/\tTRUE\t0\t$name\t$value\n";
    }
    if (file_put_contents($work . '/cookies', $jar) !== strlen($jar)) {
        throw new RuntimeException('Isolated session file could not be written.');
    }
    $getNonce = static function () use ($request, $claimPath): string {
        [$http, $body, $location, $state] = $request($claimPath);
        if ($http !== 200 || !preg_match('~name="hmt_claim_nonce"[^>]*value="([a-zA-Z0-9]+)"~', $body, $found)) {
            $screen = str_contains($body, 'Sign in to submit an application') ? 'sign-in' :
                (str_contains($body, 'data-hmt-claim-state="invalid"') ? 'invalid listing' : 'unknown');
            throw new RuntimeException("The English fixture form has no nonce (HTTP $http, screen $screen, listing $state).");
        }
        return $found[1];
    };
    $form['hmt_claim_nonce'] = $getNonce();
    $expect('invalid nonce', $request($endpoint, array_replace($form, ['hmt_claim_nonce' => 'invalid'])), [403], 'Verification failed');
    $expect('invalid listing ID', $request($endpoint, array_replace($form, ['listing_id' => 0])), [403], 'Verification failed');
    $expect('permission gate', $request($endpoint, ['action' => 'hmt_claim_decide']), [403]);
    $expect('short evidence', $request($endpoint, array_replace($form, ['evidence' => 'Short'])), [422], 'valid relationship');
    $expect('simulated save error', $request($endpoint, $form, true, 'save-error'), [500], 'could not be saved');

    update_user_meta($uid, '_hmt_claim_submission_times', array_fill(0, 5, time()));
    $expect('rate limit', $request($endpoint, $form), [429], 'Daily application limit');
    delete_user_meta($uid, '_hmt_claim_submission_times');
    update_post_meta($listing, '_hmt_claim_verified_user_id', $uid);
    $expect('already claimed', $request($endpoint, $form), [409], 'already verified');
    delete_post_meta($listing, '_hmt_claim_verified_user_id', $uid);

    $mailPath = $work . '/mail-results';
    if (is_file($mailPath)) {
        throw new RuntimeException('Unexpected mail event before valid submission.');
    }
    $expect('valid submission and EN return', $request($endpoint, $form), [302, 303], $origin . $claimPath . '&durum=gonderildi');
    $expect('duplicate request', $request($endpoint, $form), [409], 'already verified');
    $claims = $getFixtureClaims($listing, $uid);
    $events = is_file($mailPath) ? file($mailPath, FILE_IGNORE_NEW_LINES) : [];
    $mailOk = count($claims) === 1 && $events === ['captured', 'captured'];
    echo ($mailOk ? 'PASS' : 'FAIL') . ' saved record and isolated email capture ' . count($claims) . '/' . count($events) . PHP_EOL;
    $failed = $failed || !$mailOk;
    if ($mailOk) {
        wp_delete_post((int) $claims[0], true);
        delete_post_meta($listing, '_hmt_claim_pending_request_id');
        $expect('simulated mail error submit behavior', $request($endpoint, $form, true, 'mail-error'), [302, 303], 'durum=gonderildi');
        $failedMail = file($mailPath, FILE_IGNORE_NEW_LINES) === ['captured', 'captured', 'failed', 'failed'];
        echo ($failedMail ? 'PASS' : 'FAIL') . ' simulated mail error capture' . PHP_EOL;
        $failed = $failed || !$failedMail;
    }
} finally {
    if ($listing && $uid) {
        foreach ($getFixtureClaims($listing, $uid) as $claim) {
            wp_delete_post((int) $claim, true);
        }
        wp_delete_post($listing, true);
    }
    if ($uid) {
        wp_delete_user($uid);
    }
    if ($interceptorHash !== '' && realpath($mu) === $mu && hash_file('sha256', $mu) === $interceptorHash) {
        unlink($mu);
    }
    if (is_file($work . '/cookies')) {
        unlink($work . '/cookies');
    }
    $clean = (!$uid || !get_userdata($uid)) && (!$listing || !get_post($listing)) && !is_file($mu);
    echo ($clean ? 'PASS' : 'FAIL') . ' fixture cleanup' . PHP_EOL;
    $failed = $failed || !$clean;
}
exit($failed ? 1 : 0);
