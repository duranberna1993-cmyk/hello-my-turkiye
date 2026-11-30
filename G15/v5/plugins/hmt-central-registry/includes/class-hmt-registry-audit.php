<?php

final class HMT_Registry_Audit {
    private const OPTION = 'hmt_registry_audit_snapshot';
    private const ACTION = 'hmt_registry_import_audit';

    public static function seed_staging(): void {
        $base = trailingslashit(home_url());
        if ($base !== 'https://hellomyturkiye.com/hmt-test/' || get_option(self::OPTION, false) !== false) {
            return;
        }
        $snapshot = require __DIR__ . '/../data/staging-audit.php';
        $result = self::validate($snapshot, $base);
        if ($result !== null) {
            add_option(self::OPTION, $result, '', false);
        }
    }

    public static function import(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Bu işlem için yönetici yetkisi gerekiyor.', '', array('response' => 403));
        }
        check_admin_referer(self::ACTION);
        $input = $_POST['hmt_audit_json'] ?? '';
        $snapshot = is_string($input) && strlen($input) <= 120000 ? json_decode(wp_unslash($input), true) : null;
        $result = self::validate($snapshot, trailingslashit(home_url()));
        if ($result === null) {
            wp_die('Denetim verisi geçersiz veya bu WordPress ortamına ait değil.', '', array('response' => 400));
        }
        update_option(self::OPTION, $result, false);
        wp_safe_redirect(add_query_arg('page', 'hmt-central-registry', admin_url('tools.php')) . '#hmt-audit');
        exit;
    }

    public static function validate($snapshot, string $base): ?array {
        if (!is_array($snapshot) || ($snapshot['schema'] ?? null) !== 1
            || ($snapshot['base'] ?? null) !== $base || empty($snapshot['pages'])
            || !is_array($snapshot['pages']) || count($snapshot['pages']) > 100
            || !is_string($snapshot['started_utc'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:\+00:00|Z)$/D', $snapshot['started_utc'])) {
            return null;
        }
        $root = wp_parse_url($base);
        $pages = array();
        foreach ($snapshot['pages'] as $row) {
            if (!is_array($row) || !is_string($row['url'] ?? null) || strlen($row['url']) > 500
                || !is_int($row['http'] ?? null) || $row['http'] < 0 || $row['http'] > 599
                || !array_key_exists('noindex', $row) || !in_array($row['noindex'], array(true, false, null), true)
                || !is_bool($row['central_typography'] ?? null) || !is_array($row['observations'] ?? null)) {
                return null;
            }
            $url = wp_parse_url($row['url']);
            $path = $url['path'] ?? '/';
            if (($url['scheme'] ?? '') !== ($root['scheme'] ?? '') || ($url['host'] ?? '') !== ($root['host'] ?? '')
                || ($url['port'] ?? null) !== ($root['port'] ?? null)
                || strpos($path, $root['path'] ?? '/') !== 0
                || isset($url['user']) || isset($url['pass']) || isset($url['fragment'])
                || strpos(rawurldecode($path), '..') !== false
                || (isset($url['query']) && !preg_match('/^hmt_konu=[a-z0-9_-]+$/D', $url['query']))) {
                return null;
            }
            $flags = array();
            foreach (array_slice($row['observations'], 0, 30) as $flag) {
                if (is_string($flag) && preg_match('/^[a-z0-9:_-]{1,55}$/D', $flag)) {
                    $flags[$flag] = $flag;
                }
            }
            $pages[$row['url']] = array(
                'url' => $row['url'], 'http' => $row['http'], 'noindex' => $row['noindex'],
                'central_typography' => $row['central_typography'], 'observations' => array_values($flags),
            );
        }
        return array('started_utc' => $snapshot['started_utc'], 'pages' => $pages);
    }

    public static function render(): void {
        $snapshot = get_option(self::OPTION, array());
        ?>
        <h2 id="hmt-audit">Teknik denetim</h2>
        <p>Son içe aktarılan HTML taramasının HTTP, SEO ve merkezî tipografi bulguları. Mobil ve etkileşim testleri ayrıca kaydedilir.</p>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
            <?php wp_nonce_field(self::ACTION); ?>
            <label for="hmt-audit-json">Denetim JSON verisi</label><br>
            <textarea id="hmt-audit-json" name="hmt_audit_json" class="large-text code" rows="3" maxlength="120000" required></textarea>
            <?php submit_button('Son taramayı içe aktar', 'secondary'); ?>
        </form>
        <?php
        self::render_snapshot($snapshot);
        $base = trailingslashit(home_url());
        if ($base === 'https://hellomyturkiye.com/hmt-test/') {
            $zonguldak = self::validate(require __DIR__ . '/../data/zonguldak-quality-audit.php', $base);
            if ($zonguldak !== null) {
                echo '<h3>Zonguldak TR/EN kalite kontrolü</h3>';
                self::render_snapshot($zonguldak);
            }
            self::render_zonguldak_images($base);
        }
    }

    private static function render_zonguldak_images(string $base): void {
        $labels = array('hero' => 'Kapak', 'section' => 'Bölüm', 'card' => 'Kart', 'share' => 'Sosyal paylaşım');
        $home = $base . 'en/cities/zonguldak/';
        ?>
        <details>
            <summary><strong>Zonguldak İngilizce görsel eşleştirmeleri</strong></summary>
            <p>Türkçe referansla doğrulanan ve test ortamında uygulanan medya eşleştirmeleri.</p>
            <table class="widefat striped">
                <thead><tr><th>Sayfa</th><th>Görsel</th><th>Önceki kaynak</th><th>Yeni ortam kimliği</th></tr></thead>
                <tbody>
                <?php foreach (HMT_Registry_Zonguldak_En_Images::pages() as $topic => $page) :
                    $url = $topic === '' ? $home : add_query_arg('hmt_konu', $topic, $home);
                    $images = $page['images'];
                    if (isset($page['share'])) {
                        $images[] = $page['share'];
                    }
                    foreach ($images as $rule) : ?>
                        <tr>
                            <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($topic === '' ? 'Ana sayfa' : $topic); ?></a></td>
                            <td><?php echo esc_html($labels[$rule['role']]); ?></td>
                            <td><?php echo esc_html(basename($rule['from']) . (isset($rule['old_id']) ? ' · #' . $rule['old_id'] : ' · eklenti dosyası')); ?></td>
                            <td><?php echo esc_html('#' . $rule['id'] . ' · ' . basename($rule['to'])); ?></td>
                        </tr>
                    <?php endforeach;
                endforeach; ?>
                </tbody>
            </table>
        </details>
        <?php
    }

    private static function render_snapshot(array $snapshot): void {
        if (empty($snapshot['pages'])) {
            return;
        }
        ?>
        <p><?php echo esc_html($snapshot['started_utc'] . ' · ' . count($snapshot['pages']) . ' adres'); ?></p>
        <table class="widefat striped">
            <thead><tr><th>Adres</th><th>HTTP</th><th>Noindex</th><th>Merkezî tipografi</th><th>Bulgu · önem · durum</th></tr></thead>
            <tbody>
            <?php foreach ($snapshot['pages'] as $row) : ?>
                <tr>
                    <td><a href="<?php echo esc_url($row['url']); ?>"><?php echo esc_html($row['url']); ?></a></td>
                    <td><?php echo esc_html($row['http'] ? (string) $row['http'] : 'Ölçülemedi'); ?></td>
                    <td><?php echo esc_html($row['noindex'] === null ? 'Ölçülemedi' : ($row['noindex'] ? 'Var' : 'Bulunamadı')); ?></td>
                    <td><?php echo esc_html($row['central_typography'] ? 'Yüklendi' : 'Ölçülen yanıtta yok'); ?></td>
                    <td>
                        <?php if (!$row['observations']) : ?>Bu taramada HTML bulgusu yok.<?php endif; ?>
                        <?php foreach ($row['observations'] as $flag) : ?>
                            <?php
                            $status = array('fixed' => 'Düzeltildi', 'unverified' => 'Doğrulanamadı', 'tested' => 'Test edildi');
                            $state = $status[explode(':', $flag, 2)[0]] ?? 'Açık (tarama anında)';
                            ?>
                            <div><?php echo esc_html($flag . ' · ' . self::severity($flag) . ' · ' . $state); ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    private static function severity(string $flag): string {
        if (in_array($flag, array('multiple:robots', 'multiple:canonical', 'missing:canonical', 'h1_count'), true)) {
            return 'Yüksek';
        }
        return 'Orta';
    }
}
