<?php

final class HMT_Registry_Topic_Showcase {
    public static function schedule_available(): bool {
        return is_callable(array('HMTB_Planner', 'schedule'));
    }

    public static function resolve(string $province, string $topic, array $category_map, int $district): array {
        $layout = array('top'=>array_fill(0, 3, null), 'bottom'=>array_fill(0, 3, null), 'directory'=>array());
        if ($topic === 'holiday_planner' || HMT_Registry_Directory::query_args($province, $topic, $category_map, $district) === null) {
            return $layout;
        }
        $directory = HMT_Registry_Directory::listing_ids($province, $topic, $category_map, $district);
        $rows = self::schedule_available() ? HMTB_Planner::schedule($province) : array();
        $today = current_time('Y-m-d');
        $bookings = array();
        foreach (is_array($rows) ? $rows : array() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $start = $row['effective_start'] ?? null;
            $end = $row['effective_end'] ?? null;
            $slot = $row['slot'] ?? null;
            if (($row['topic'] ?? null) !== $topic
                || ($row['province'] ?? $province) !== $province
                || !in_array($row['placement'] ?? null, array('top','bottom'), true)
                || !in_array($slot, array(1,2,'1','2'), true)
                || !self::valid_date($start) || !self::valid_date($end)
                || $today < $start || $today > $end) {
                continue;
            }
            $business = filter_var($row['business'] ?? null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
            $booking = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
            if ($business && $booking) {
                $bookings[] = array('business'=>$business, 'placement'=>$row['placement'],
                    'slot'=>(int) $slot);
            }
        }

        $used = array();
        $scheduled_ids = array_unique(array_column($bookings, 'business'));
        $eligible = $scheduled_ids ? HMT_Registry_Directory::listing_ids($province, $topic, $category_map, $district, $scheduled_ids) : array();
        foreach ($bookings as $row) {
            $id = $row['business'];
            $pos = $row['placement'];
            $slot = $row['slot'];
            if (isset($used[$id]) || $layout[$pos][$slot] !== null || !in_array($id, $eligible, true)
                || !self::image_url($id)) {
                continue;
            }
            $layout[$pos][$slot] = array('id'=>$id, 'kind'=>$slot === 1 ? 'sponsor' : 'monthly');
            $used[$id] = true;
        }

        $curated = array();
        foreach ($directory as $id) {
            if (!isset($used[$id]) && self::image_url($id)) {
                $curated[] = $id;
            }
        }
        foreach (array('top','bottom') as $pos) {
            for ($slot = 0; $slot < 3; ++$slot) {
                if ($layout[$pos][$slot] === null && $curated) {
                    $id = array_shift($curated);
                    $layout[$pos][$slot] = array('id'=>$id, 'kind'=>'curated');
                    $used[$id] = true;
                }
            }
        }
        $layout['directory'] = array_values(array_diff($directory, array_keys($used)));
        return $layout;
    }

    private static function valid_date($value): bool {
        return is_string($value) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private static function image_url(int $id): string {
        $media = function_exists('directorist_get_listing_thumbnail_id')
            ? directorist_get_listing_thumbnail_id($id) : get_post_thumbnail_id($id);
        return $media && wp_attachment_is_image($media) ? (string) wp_get_attachment_image_url($media, 'medium_large') : '';
    }

    public static function render(array $slots, string $placement, string $lang): void {
        $en = $lang === 'en';
        $heading = $placement === 'top' ? ($en ? 'Local businesses' : 'Yerel işletmeler')
            : ($en ? 'More local businesses' : 'Diğer yerel işletmeler');
        ?>
        <div data-hmt-showcase="<?php echo esc_attr($placement); ?>">
            <?php if (array_filter($slots)) : ?>
                <section class="hmt-registry-topic__showcase" aria-label="<?php echo esc_attr($heading); ?>">
                    <h3><?php echo esc_html($heading); ?></h3>
                    <ul>
                        <?php foreach (array_filter($slots) as $slot => $row) :
                            $id = $row['id'];
                            $label = $row['kind'] === 'monthly' ? ($en ? 'Monthly sponsor' : 'Aylık sponsor')
                                : ($en ? 'Sponsored' : 'Sponsorlu');
                            ?>
                            <li data-hmt-showcase-slot="<?php echo esc_attr((string) $slot); ?>">
                                <a href="<?php echo esc_url(get_permalink($id)); ?>">
                                    <img src="<?php echo esc_url(self::image_url($id)); ?>" alt="" loading="lazy">
                                    <?php echo esc_html(get_the_title($id)); ?>
                                </a>
                                <?php if ($row['kind'] !== 'curated') : ?><span><?php echo esc_html($label); ?></span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>
        <?php
    }
}
