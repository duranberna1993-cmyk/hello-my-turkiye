<?php

final class HMT_Registry_Topic_Chapters {
    public static function prepare(string $province, string $topic, string $lang, array $records): array {
        $sections = array();
        $districts = array();
        $verified = HMT_Registry_Topic_View::verified_records($records, $province, $topic, $lang);
        foreach (array_slice($verified, 0, 30) as $record) {
            $images = array();
            foreach (array_slice((array) ($record['image_ids'] ?? array()), 0, 3) as $id) {
                if (is_int($id) && $id > 0 && wp_attachment_is_image($id)) {
                    $images[$id] = $id;
                }
            }
            $sections[] = array(
                'title'=>$record['title'], 'text'=>$record['description'], 'source'=>$record['source'],
                'image_ids'=>array_values($images), 'visual_slots'=>count($images),
            );
            $name = $record['district'] ?? null;
            if (count($districts) < 12 && is_string($name) && ($name = trim($name)) !== '' && !isset($districts[$name])) {
                $districts[$name] = array($name, $record['title'], $record['description']);
            }
        }
        return array('sections'=>$sections, 'districts'=>array_values($districts));
    }

    public static function render(string $topic, string $lang, array $sections, string $id): void {
        if (!$sections) {
            return;
        }
        $en = $lang === 'en';
        $design_enabled = function_exists('hmt_dc_enabled') && hmt_dc_enabled();
        $motifs = $design_enabled && defined('HMT_DC_DIR') ? HMT_Registry_Topic_View::motif_names($topic) : array();
        $motions = $design_enabled && function_exists('hmt_dc_ds_motions') ? hmt_dc_ds_motions() : array();
        $motions = is_array($motions) ? array_values(array_filter($motions, 'is_string')) : array();
        $topic_index = array_search($topic, array_keys(HMT_Registry::catalog()['topics']), true);
        ?>
        <div class="hmt-registry-topic__sections">
            <?php foreach ($sections as $index => $section) :
                $number = $index + 1;
                $anchor = $id . '-section-' . $number;
                $ornament = $design_enabled && function_exists('hmt_dc_ds_ornament_asset') ? hmt_dc_ds_ornament_asset($number) : '';
                $motion = $motions ? $motions[($index + (int) $topic_index * 3) % count($motions)] : '';
                ?>
                <section class="hmt-registry-topic__section" id="<?php echo esc_attr($anchor); ?>" data-hmt-topic-section<?php if ($ornament) : ?>
                    data-hmt-ornament="<?php echo esc_attr(sprintf('%02d', $number)); ?>"
                    style="<?php echo esc_attr('--hmt-topic-ornament:url("' . esc_url_raw($ornament) . '")'); ?>"<?php endif; ?>>
                    <div class="hmt-registry-topic__copy">
                        <?php if ($motifs) :
                            $motif = $motifs[$index % count($motifs)];
                            if (is_readable(HMT_DC_DIR . 'assets/topic-motifs/' . $motif . '.svg')) : ?>
                                <img class="hmt-registry-topic__motif" src="<?php echo esc_url(plugins_url('assets/topic-motifs/' . $motif . '.svg', HMT_DC_DIR . 'hmt-design-center.php')); ?>" alt="" width="34" height="34" loading="lazy">
                            <?php endif;
                        endif; ?>
                        <h3><?php echo esc_html($section['title']); ?></h3>
                        <p><?php echo nl2br(esc_html($section['text']), false); ?></p>
                        <a href="<?php echo esc_url($section['source']); ?>"><?php echo esc_html($en ? 'Source' : 'Kaynak'); ?></a>
                    </div>
                    <?php if ($section['image_ids']) : ?>
                        <div class="hmt-registry-topic__deck hmt-ds-motion" data-hmt-ds-motion="<?php echo esc_attr($motion); ?>" tabindex="0" role="group" aria-label="<?php echo esc_attr($section['title']); ?>">
                            <?php foreach ($section['image_ids'] as $slot => $image_id) : ?>
                                <div style="<?php echo esc_attr('--hmt-topic-slot:' . $slot); ?>">
                                    <?php echo wp_get_attachment_image($image_id, 'large', false, array('loading'=>'lazy')); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
                <?php if ($number % 3 === 0 && !empty($sections[$number]['image_ids'])) : ?>
                    <aside class="hmt-registry-topic__transition" data-hmt-topic-transition>
                        <div>
                            <p><?php echo esc_html($en ? 'Up next' : 'Sıradaki bölüm'); ?></p>
                            <a href="<?php echo esc_url('#' . $id . '-section-' . ($number + 1)); ?>"><?php echo esc_html($sections[$number]['title']); ?></a>
                        </div>
                        <?php echo wp_get_attachment_image($sections[$number]['image_ids'][0], 'large', false, array('loading'=>'lazy')); ?>
                    </aside>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php
    }

    public static function render_districts(array $districts, string $lang, string $id): void {
        $en = $lang === 'en';
        if ($districts) : ?>
            <section class="hmt-registry-topic__districts" data-hmt-topic-districts>
                <h3><?php echo esc_html($en ? 'Explore the districts' : 'İlçeleri Keşfet'); ?></h3>
                <div data-hmt-district-buttons hidden>
                    <?php foreach ($districts as $index => $district) : ?>
                        <button type="button" aria-controls="<?php echo esc_attr($id . '-district-' . $index); ?>" aria-pressed="false"><?php echo esc_html($district[0]); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php foreach ($districts as $index => $district) : ?>
                    <div id="<?php echo esc_attr($id . '-district-' . $index); ?>" data-hmt-district-panel>
                        <h4><?php echo esc_html($district[0]); ?></h4>
                        <p><?php echo esc_html($district[2]); ?></p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif;
    }
}
