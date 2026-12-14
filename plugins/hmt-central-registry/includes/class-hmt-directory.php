<?php

final class HMT_Registry_Directory {
    const POST_TYPE = 'at_biz_dir';
    const LOCATION = 'at_biz_dir-location';
    const CATEGORY = 'at_biz_dir-category';

    private static $location_terms = null;
    private static $location_scopes = array();

    private static function all_location_terms(): array {
        if (self::$location_terms === null) {
            global $wpdb;
            $rows = $wpdb->get_results("SELECT t.term_id, t.slug, tt.term_taxonomy_id, tt.parent FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id WHERE tt.taxonomy='at_biz_dir-location'", OBJECT_K);
            self::$location_terms = is_array($rows) ? $rows : array();
        }
        return self::$location_terms;
    }

    private static function location_root(int $id, array $terms): int {
        $seen = array();
        while ($id > 0 && isset($terms[$id]) && !isset($seen[$id])) {
            $seen[$id] = true;
            $parent = (int) $terms[$id]->parent;
            if ($parent === 0) { return $id; }
            $id = $parent;
        }
        return 0;
    }

    /** Accept only one registered province, including its proven reciprocal EN root. */
    private static function location_scope(string $province): ?array {
        if (array_key_exists($province, self::$location_scopes)) { return self::$location_scopes[$province]; }
        if (!HMT_Registry::province($province)) { return self::$location_scopes[$province] = null; }
        $terms = self::all_location_terms();
        $roots = array();
        foreach ($terms as $id => $term) {
            if ((int) $term->parent === 0 && $term->slug === $province) { $roots[] = (int) $id; }
        }
        if (count($roots) !== 1) { return self::$location_scopes[$province] = null; }
        $tr = $roots[0];
        if (function_exists('pll_get_term_language') && pll_get_term_language($tr, 'slug') !== 'tr') {
            return self::$location_scopes[$province] = null;
        }
        if (function_exists('pll_get_term') && function_exists('pll_get_term_language')) {
            $en = (int) pll_get_term($tr, 'en');
            if ($en && $en !== $tr && isset($terms[$en]) && (int) $terms[$en]->parent === 0
                && $terms[$en]->slug === $province . '-en' && pll_get_term_language($en, 'slug') === 'en'
                && (int) pll_get_term($en, 'tr') === $tr) { $roots[] = $en; }
        }
        $allowed = array(); $foreign = array();
        foreach ($terms as $id => $term) {
            $tt = (int) $term->term_taxonomy_id;
            if ($tt < 1) { return self::$location_scopes[$province] = null; }
            if (in_array(self::location_root((int) $id, $terms), $roots, true)) { $allowed[] = $tt; }
            else { $foreign[] = $tt; }
        }
        return self::$location_scopes[$province] = array('tr_root'=>$tr, 'allowed'=>$allowed, 'foreign'=>$foreign);
    }

    /** Apply before COUNT, ordering and pagination; never remove rows after slicing. */
    public static function exclusive_location_query(string $province): ?array {
        $scope = self::location_scope($province);
        if (!$scope || !$scope['allowed']) { return null; }
        $query = array('relation'=>'AND', array('taxonomy'=>self::LOCATION, 'field'=>'term_taxonomy_id',
            'terms'=>$scope['allowed'], 'include_children'=>false, 'operator'=>'IN'));
        if ($scope['foreign']) {
            $query[] = array('taxonomy'=>self::LOCATION, 'field'=>'term_taxonomy_id',
                'terms'=>$scope['foreign'], 'include_children'=>false, 'operator'=>'NOT IN');
        }
        return $query;
    }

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
        return array_values(array_unique(array_map('intval', get_posts($args))));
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
        $scope = self::location_scope($province);
        $exclusive = self::exclusive_location_query($province);
        if (!$scope || !$exclusive) { return null; }
        $root_id = $scope['tr_root'];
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
                $exclusive,
                array('taxonomy' => self::LOCATION, 'field' => 'term_id',
                    'terms' => array($district_id ?: $root_id), 'include_children' => true),
                array('taxonomy' => self::CATEGORY, 'field' => 'term_id',
                    'terms' => array_values(array_unique($categories)), 'include_children' => false),
            ),
        );
    }

    /** Read-only local assignment audit for the banner panel and CLI. */
    public static function location_status(string $province): array {
        $out = array('ok'=>false, 'count'=>0, 'foreign'=>0,
            'status'=>array('publish'=>0,'draft'=>0,'pending'=>0,'private'=>0,'other'=>0), 'reason'=>'');
        if (!HMT_Registry::province($province)) {
            $out['reason'] = 'İl Registry’de bulunamadı.';
            return $out;
        }
        $scope = self::location_scope($province);
        if (!$scope) {
            $out['reason'] = 'İl için tek bir TR konum kökü doğrulanamadı; vitrin yer tutucu gösterir.';
            return $out;
        }
        $ids = get_posts(array(
            'post_type' => self::POST_TYPE,
            'post_status' => array('publish','draft','pending','private','future'),
            'posts_per_page' => 500, 'fields' => 'ids', 'lang' => '',
            'suppress_filters' => true, 'has_password' => false,
            'tax_query' => array('relation'=>'AND', self::exclusive_location_query($province)),
        ));
        global $wpdb;
        foreach ((array) $ids as $id) {
            $post = get_post((int) $id);
            if (!$post) continue;
            $status = isset($out['status'][$post->post_status]) ? $post->post_status : 'other';
            $out['status'][$status]++;
            $assigned = $wpdb->get_col($wpdb->prepare("SELECT r.term_taxonomy_id FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id WHERE r.object_id=%d AND tt.taxonomy=%s", (int) $id, self::LOCATION));
            if (is_array($assigned) && array_diff(array_map('intval', $assigned), $scope['allowed'])) $out['foreign']++;
        }
        $out['ok'] = true;
        $out['count'] = $out['status']['publish'];
        if ($out['count'] === 0) {
            $waiting = $out['status']['draft'] + $out['status']['pending'] + $out['status']['private'];
            $out['reason'] = $waiting > 0
                ? 'Yayımlanmış işletme yok; taslak/onay bekleyen kayıt var.'
                : 'Bu ilde Directorist kaydı yok.';
        } elseif ($out['foreign'] > 0) {
            $out['reason'] = $out['foreign'] . ' yayımlanmış kayıt başka il konumuyla da eşleşmiş; vitrinde kullanılmaz.';
        }
        return $out;
    }

    /** Reject listings whose location assignments include another province. */
    public static function listing_belongs_to(string $province, int $listing_id): bool {
        if (!HMT_Registry::province($province) || get_post_type($listing_id) !== self::POST_TYPE
            || get_post_status($listing_id) !== 'publish') {
            return false;
        }
        $scope = self::location_scope($province);
        if (!$scope) { return false; }
        global $wpdb;
        // Raw relationship read: Polylang must not hide a foreign-language assignment.
        $assigned = $wpdb->get_col($wpdb->prepare("SELECT r.term_taxonomy_id FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=r.term_taxonomy_id WHERE r.object_id=%d AND tt.taxonomy=%s", $listing_id, self::LOCATION));
        return is_array($assigned) && $assigned && !array_diff(array_map('intval', $assigned), $scope['allowed']);
    }
}
