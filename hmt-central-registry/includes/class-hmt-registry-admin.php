<?php

final class HMT_Registry_Admin {
    public static function register(): void {
        add_management_page('HMT Merkezî Kayıt', 'HMT Merkezî Kayıt', 'manage_options',
            'hmt-central-registry', array(__CLASS__, 'render'));
    }

    public static function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Bu sayfayı görüntüleme yetkiniz yok.');
        }
        $catalog = HMT_Registry::catalog();
        $provinces = $catalog['provinces'] ?? array();
        $topics = $catalog['topics'] ?? array();
        $province = self::selection('hmt_city', $provinces, 'bartin');
        $topic = self::selection('hmt_topic', $topics, 'places');
        $lang = self::selection('hmt_lang', array('tr'=>true, 'en'=>true), 'tr');
        $records = HMT_Registry_Topic_View::stored_records($province, $topic, $lang);
        $settings = function_exists('hmt_dc_settings') ? (array) hmt_dc_settings() : array();
        $media = $catalog['media'][$province][$topic] ?? array();
        $card_url = HMT_Registry::card_url($province, $topic);
        $patterns = function_exists('hmt_dc_ds_ornament_patterns') ? (array) hmt_dc_ds_ornament_patterns() : array();
        $motions = function_exists('hmt_dc_ds_motions') ? (array) hmt_dc_ds_motions() : array();
        ?>
        <div class="wrap">
            <h1>HMT Merkezî Kayıt</h1>
            <p>İl, konu ve dil seçerek doğrulanmış kayıtları ve bağlı bileşenleri inceleyin.</p>
            <form method="get" action="<?php echo esc_url(admin_url('tools.php')); ?>">
                <input type="hidden" name="page" value="hmt-central-registry">
                <?php self::select('hmt_city', 'İl', array_map(static function ($row) { return $row['tr']; }, $provinces), $province); ?>
                <?php self::select('hmt_topic', 'Konu', array_map(static function ($row) { return $row['tr']; }, $topics), $topic); ?>
                <?php self::select('hmt_lang', 'Dil', array('tr'=>'Türkçe','en'=>'English'), $lang); ?>
                <button class="button">Görüntüle</button>
            </form>
            <h2><?php echo esc_html(($provinces[$province][$lang] ?? '') . ' · ' . ($topics[$topic][$lang] ?? '')); ?></h2>
            <table class="widefat striped">
                <tbody>
                    <tr><th scope="row">İl sayfası</th><td><?php echo esc_html((string) HMT_Registry::page_id($province, $lang)); ?></td></tr>
                    <tr><th scope="row">Medya</th><td>
                        <?php if ($card_url) : ?><a href="<?php echo esc_url($card_url); ?>">Çözümlenen kart medyası</a><?php else : ?>Merkezî kart medyası yok.<?php endif; ?>
                        <?php if (!empty($media['path'])) : ?><code><?php echo esc_html($media['path']); ?></code><?php endif; ?>
                    </td></tr>
                    <tr><th scope="row">Motif ve desen</th><td><?php echo esc_html(implode(', ', HMT_Registry_Topic_View::motif_names($topic))); ?>
                        <details><summary>Tasarım Merkezi desenleri (<?php echo esc_html((string) count($patterns)); ?>)</summary>
                            <ul><?php foreach ($patterns as $pattern) : if (!is_array($pattern)) { continue; } ?>
                                <li><?php echo esc_html(($pattern['id'] ?? '') . ' · ' . ($pattern['name'] ?? '')); ?></li>
                            <?php endforeach; ?></ul>
                        </details>
                    </td></tr>
                    <tr><th scope="row">Kart hareketleri</th><td><?php echo esc_html(implode(', ', array_filter($motions, 'is_string'))); ?></td></tr>
                    <tr><th scope="row">Tasarım ayarları</th><td>
                        <?php foreach (array('accent','paper','ink') as $field) : ?>
                            <?php if (is_string($settings[$field] ?? null)) : ?><code><?php echo esc_html($field . ' ' . $settings[$field]); ?></code><?php endif; ?>
                        <?php endforeach; ?>
                    </td></tr>
                    <tr><th scope="row">Bartın bölüm işleyicisi</th><td><?php echo HMT_Registry_Bartin_Adapter::renderer_available() ? 'İzole önizlemeye bağlı' : 'Önizleme bağlantısı kapalı'; ?></td></tr>
                    <tr><th scope="row">Merkezi Banner</th><td><?php echo class_exists('HMTB_Planner') ? 'Rezervasyon sağlayıcısı yüklü' : 'Rezervasyon sağlayıcısı bu istekte bulunamadı'; ?></td></tr>
                    <tr><th scope="row">Directorist</th><td><?php echo post_type_exists(HMT_Registry_Directory::POST_TYPE) ? 'İşletme kayıt türü etkin' : 'İşletme kayıt türü bulunamadı'; ?></td></tr>
                </tbody>
            </table>
            <h2>Doğrulanmış içerik (<?php echo esc_html((string) count($records)); ?>)</h2>
            <?php if (!$records) : ?><p>Bu seçimde doğrulanmış merkezî içerik bulunamadı.</p><?php endif; ?>
            <?php foreach ($records as $record) : ?>
                <details>
                    <summary><?php echo esc_html($record['title']); ?></summary>
                    <p><?php echo esc_html($record['description']); ?></p>
                    <p><a href="<?php echo esc_url($record['source']); ?>">Kaynak</a> · <?php echo esc_html($record['verified_on']); ?></p>
                    <?php if (is_int($record['banner_id'] ?? null) && wp_attachment_is_image($record['banner_id'])) : ?>
                        <p>Kapak medyası #<?php echo esc_html((string) $record['banner_id']); ?></p>
                    <?php endif; ?>
                    <?php foreach (array_slice((array) ($record['image_ids'] ?? array()), 0, 3) as $id) :
                        if (!is_int($id) || $id <= 0 || !wp_attachment_is_image($id)) { continue; }
                        $src = wp_get_attachment_image_url($id, 'thumbnail');
                        if (!$src) { continue; }
                        ?>
                        <a href="<?php echo esc_url($src); ?>">Bölüm medyası #<?php echo esc_html((string) $id); ?></a>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </div>
        <?php
    }

    private static function selection(string $field, array $choices, string $default): string {
        $value = $_GET[$field] ?? null;
        return is_string($value) && isset($choices[$value]) ? $value : $default;
    }

    private static function select(string $name, string $label, array $options, string $current): void {
        echo '<label for="' . esc_attr($name) . '">' . esc_html($label) . '</label> ';
        echo '<select id="' . esc_attr($name) . '" name="' . esc_attr($name) . '">';
        foreach ($options as $key => $text) {
            echo '<option value="' . esc_attr($key) . '"' . selected($key, $current, false) . '>' . esc_html($text) . '</option>';
        }
        echo '</select> ';
    }
}
