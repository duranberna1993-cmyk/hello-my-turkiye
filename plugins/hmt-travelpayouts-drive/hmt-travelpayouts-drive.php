<?php
/**
 * Plugin Name: HMT Travelpayouts Drive — Tek Merkez
 * Description: Travelpayouts Drive kodunu yalnızca ziyaretçi sayfalarının HEAD alanına bir kez ekler. Eklentiyi devre dışı bırakarak kolayca kaldırabilirsiniz.
 * Version: 1.0.0
 * Author: Hello My Türkiye
 * Requires PHP: 7.4
 * Text Domain: hmt-travelpayouts-drive
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', 'hmt_travelpayouts_drive_inject', 1);
function hmt_travelpayouts_drive_inject() {
    if (strtolower((string) ($_SERVER["HTTP_HOST"] ?? "")) === "staging.hellomyturkiye.com") {
        return;
    }

    if (is_admin() || is_feed() || is_robots()) {
        return;
    }
    ?>
<script nowprocket data-noptimize="1" data-cfasync="false" data-wpfc-render="false" seraph-accel-crit="1" data-no-defer="1" data-cmp-ab="2">
(function () {
    if (document.querySelector('script[src^="https://tp-em.com/NjA1NDIy.js"]')) {
        return;
    }
    var script = document.createElement("script");
    script.async = 1;
    script.setAttribute("data-cmp-ab", "2");
    script.setAttribute("data-hmt-travelpayouts-drive", "1");
    script.src = 'https://tp-em.com/NjA1NDIy.js?t=605422';
    document.head.appendChild(script);
})();
</script>
    <?php
}
