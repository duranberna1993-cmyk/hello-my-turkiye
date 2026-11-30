<?php

final class HMT_Registry_Directory {
    const POST_TYPE = 'at_biz_dir';
    const LOCATION = 'at_biz_dir-location';
    const CATEGORY = 'at_biz_dir-category';

    public static function listing_ids(string $province, string $topic, array $category_map, int $district_id = 0, array $only_ids = array()): array {
        $args = self::query_args($province, $topic, $category_map, $district_id);
        if ($args === null) {
            return array();
        }
        $args['fields'] = 'ids';
        if ($only_ids) {
            $args['post__in'] = array_values($only_ids);
            $args['posts_per_page'] = count($only_ids);
        }
        $ids = array();
        foreach (get_posts($args) as $id) {
            if (self::listing_belongs_to($province, (int) $id)) {
                $ids[] = (int) $id;
            }
        }
        return $ids;
    }

    /**
     * Returns arguments for a single province, district and topic. The caller
     * supplies an explicit topic-to-category map from its verified configuration.
     */
    public static function query_args(string $province, string $topic, array $category_map, int $district_id = 0): ?array {
        if (!HMT_Registry::province($province) || !HMT_Registry::topic($topic)
            || !taxonomy_exists(self::LOCATION) || !taxonomy_exists(self::CATEGORY)) {
            return null;
        }
        $categories = $category_map[$topic] ?? array();
        if (!is_array($categories) || !$categories || count($categories) > 30) {
            return null;
        }
        foreach ($categories as $id) {
            if (!is_int($id) || $id < 1 || !term_exists($id, self::CATEGORY)) {
                return null;
            }
        }
        $root = get_term_by('slug', $province, self::LOCATION);
        if (!$root || (int) $root->parent !== 0) {
            return null;
        }
        $root_id = (int) $root->term_id;
        if ($district_id !== 0 && !in_array($root_id, array_map('intval', get_ancestors($district_id, self::LOCATION)), true)) {
            return null;
        }
        return array(
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 12,
            'no_found_rows' => true,
            'tax_query' => array(
                'relation' => 'AND',
                array('taxonomy' => self::LOCATION, 'field' => 'term_id',
                    'terms' => array($district_id ?: $root_id), 'include_children' => true),
                array('taxonomy' => self::CATEGORY, 'field' => 'term_id',
                    'terms' => array_values(array_unique($categories)), 'include_children' => false),
            ),
        );
    }

    /** Reject listings whose location assignments include another province. */
    public static function listing_belongs_to(string $province, int $listing_id): bool {
        if (!HMT_Registry::province($province) || get_post_type($listing_id) !== self::POST_TYPE
            || get_post_status($listing_id) !== 'publish') {
            return false;
        }
        $root = get_term_by('slug', $province, self::LOCATION);
        $terms = get_the_terms($listing_id, self::LOCATION);
        if (!$root || (int) $root->parent !== 0 || !is_array($terms) || !$terms) {
            return false;
        }
        $root_id = (int) $root->term_id;
        foreach ($terms as $term) {
            $id = (int) $term->term_id;
            if ($id !== $root_id && !in_array($root_id, array_map('intval', get_ancestors($id, self::LOCATION)), true)) {
                return false;
            }
        }
        return true;
    }
}
