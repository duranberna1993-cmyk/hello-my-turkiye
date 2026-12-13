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
        $providers = self::providers($province, $topic, $lang);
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
                    <?php $contract = class_exists('HMT_Page_Contract') ? HMT_Page_Contract::get($topic) : null;
                    $contract_errors = $contract ? HMT_Page_Contract::validate($topic) : array(); ?>
                    <tr><th scope="row">Sayfa sözleşmesi</th><td>
                        <?php if ($contract) : ?>
                            <?php echo esc_html((string) count(HMT_Page_Contract::sections($topic)) . ' bölüm · '); ?>
                            <?php echo $contract_errors ? esc_html('FAIL: ' . implode('; ', $contract_errors)) : 'PASS'; ?>
                            <?php if (function_exists('hmt_dc_effective_design')) : $design = hmt_dc_effective_design($topic, $province); ?>
                                <?php echo esc_html(' · tasarım ' . $design['source'] . ' · override ' . ($design['has_override'] ? 'var' : 'yok')); ?>
                            <?php endif; ?>
                        <?php else : ?>Bu konu için sözleşme tanımlı değil.<?php endif; ?>
                    </td></tr>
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
                </tbody>
            </table>
            <h2>Bileşen kaynakları ve eşlemeler</h2>
            <table class="widefat striped">
                <thead><tr>
                    <th scope="col">Bileşen</th><th scope="col">Eklenti / sürüm</th>
                    <th scope="col">İl · Konu · Dil</th><th scope="col">Kayıt durumu</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($providers as $provider) : ?>
                        <tr>
                            <th scope="row"><?php echo esc_html($provider['component']); ?></th>
                            <td><?php echo esc_html($provider['plugin']); ?><br><code><?php echo esc_html($provider['path']); ?></code></td>
                            <td><code><?php echo esc_html($province . ' · ' . $topic . ' · ' . $lang); ?></code></td>
                            <td><?php echo esc_html($provider['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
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
            <?php HMT_Registry_Audit::render(); ?>
        </div>
        <?php
    }

    private static function providers(string $province, string $topic, string $lang): array {
        $directory_map = HMT_Registry_Topic_View::directory_categories($province);
        $query = HMT_Registry_Directory::query_args($province, $topic, $directory_map);
        $category_ids = $query['tax_query'][1]['terms'] ?? array();
        $protected = $topic === 'holiday_planner';
        $reference = $province === 'zonguldak';
        $page_id = HMT_Registry::verified_page_id($province, $lang);
        $translation = HMT_Registry::translation_id($province, $lang);
        $rows = array(
            array('Bölüm şablonu ve ilçe düğmeleri', 'hmt-central-registry/hmt-central-registry.php',
                $protected ? 'Tatil Planlayıcı korunuyor' : ($reference ? 'Zonguldak tasarım ve içerik referansı · özel önizleme' : 'Özel önizleme')),
            array('İl sayfası ve konu yönlendirmesi', 'hmt-central-core/hmt-central-core.php',
                $page_id ? 'İl kökü doğrulandı #' . $page_id : 'İl kökü veya dil henüz doğrulanmadı'),
            array('Motif, desen ve kart hareketleri', 'hmt-design-center/hmt-design-center.php',
                function_exists('hmt_dc_enabled') && hmt_dc_enabled() && function_exists('hmt_dc_ds_ornament_asset')
                    && function_exists('hmt_dc_ds_motions') ? 'Tasarım arayüzü kullanılabilir' : 'Tasarım arayüzü bulunamadı'),
            array('İşletme dizini', 'directorist/directorist-base.php',
                $protected ? 'Önizleme kapsamı dışında' : ($category_ids ? 'İl kökü ve kategori eşleşti · #' . implode(', #', $category_ids)
                    : 'Kullanılabilir il ve kategori eşlemesi yok')),
            array('Üst / alt vitrin rezervasyonu', 'hmt-banner-planlayici/hmt-banner-planlayici.php',
                $protected ? 'Önizleme kapsamı dışında' : (HMT_Registry_Topic_Showcase::schedule_available()
                    ? 'Takvim arayüzü kullanılabilir · geçerli kayıtlar önizlemede okunur' : 'Takvim arayüzü bulunamadı')),
            array('Mevcut vitrin yerleşimi', 'hmt-central-banner/hmt-central-banner.php',
                $reference ? 'Zonguldak için kurulum envanteri · konu yerleşimi canlı çıktıda doğrulanır' : 'Bu il için mevcut vitrin yerleşimi doğrulanmadı'),
            array('Canonical', 'seo-by-rank-math/rank-math.php', 'Son HTTP yanıtında doğrulanır'),
            array('Dil alternatifi / hreflang', 'polylang/polylang.php',
                $translation ? 'Karşılıklı il kökü doğrulandı #' . $translation . ' · konu etiketi HTTP yanıtında doğrulanır'
                    : 'Karşılıklı il kökü doğrulanmadı'),
        );
        if ($province === 'bartin') {
            $rows[] = array('Bartın test pilotu', 'hmt-bartin-21-pilot/hmt-bartin-21-pilot.php',
                !$protected && HMT_Registry_Bartin_Adapter::renderer_available()
                    ? 'Arşiv 0.3.11 bölüm işleyicisi · izole önizleme'
                    : 'Pilot kapsamı · mevcut sürüm için kaynak doğrulaması ayrı yapılır');
        }
        if ($reference) {
            $specific = array(
                'places'=>array('hmt-zonguldak-places-data/hmt-zonguldak-places-data.php'),
                'holiday_planner'=>array('hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php'),
                'education'=>array('hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial.php', 'hmt-zonguldak-egitim/hmt-zonguldak-egitim.php'),
                'events'=>array('hmt-events-editorial-only/hmt-events-editorial-only.php'),
                'transport'=>array('hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php'),
                'history'=>array('hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php'),
            );
            $rows[] = array('Konu gezinme kartları', 'hmt-directorist-photo-bridge/hmt-directorist-photo-bridge.php',
                'Zonguldak il kökü kart kaynağı · konu sayfası bannerından bağımsız');
            $rows[] = array('Konu işletme köprüsü', 'hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php',
                'Zonguldak envanteri · seçili konu ve dilde çıktı doğrulaması gerekli');
            foreach ($specific[$topic] ?? array() as $plugin) {
                $rows[] = array('Zonguldak konu katmanı', $plugin, 'Konu envanteri · dilde etkin çıktı ayrıca doğrulanır');
            }
        }

        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        $installed = get_plugins();
        return array_map(static function ($row) use ($installed) {
            list($component, $path, $status) = $row;
            $data = $installed[$path] ?? null;
            $plugin = $data ? $data['Name'] . ' ' . $data['Version'] . (is_plugin_active($path) ? ' · Etkin' : ' · Pasif')
                : 'Kurulumda bulunamadı';
            return compact('component', 'path', 'plugin', 'status');
        }, $rows);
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
