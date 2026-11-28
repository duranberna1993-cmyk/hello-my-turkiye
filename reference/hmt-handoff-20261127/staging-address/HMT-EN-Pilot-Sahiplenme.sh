#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
root=/home/hellomyt/public_html/hmt-test
file=wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
target="$root/$file"
pre=/home/hellomyt/hmt-v2-package.mIejU2Kr/protected-preflight.php
old=7a8cda7a7efd86bffd04a8b1d2d8539b20fce3c5d56dbdd1e1c1bf8cea51e53a
new=c3d31bde39c1b1d10e1b7b7d1c785cd2fdd2576b8d814751faab564e40d735c5
php_cmd=${HMT_PHP:-php}
mode=${1:-apply}
temp=''
armed=0

die() { printf '%s\n' "$*" >&2; exit 1; }
sha() { sha256sum -- "$1" | cut -d' ' -f1; }
private_dir() { [[ -d $1 && -O $1 && $(realpath -e "$1") == "$1" && $(stat -c %a "$1") == 700 ]]; }
install_copy() {
    local input=$1 expected=$2
    temp=$(mktemp "$work/.replacement.XXXXXXXX") || return 1
    cp -p -- "$work/original.php" "$temp" || return 1
    cat -- "$input" > "$temp" || return 1
    [[ $(sha "$temp") == "$expected" && $(stat -c '%u:%g:%a' "$temp") == "$(stat -c '%u:%g:%a' "$work/original.php")" ]] || return 1
    mv -fT -- "$temp" "$target" || return 1
    temp=''
    [[ $(sha "$target") == "$expected" ]]
}
cleanup() {
    local rc=$?
    trap - EXIT
    [[ -z $temp ]] || rm -f -- "$temp"
    if ((rc != 0 && armed)); then
        local current
        current=$(sha "$target")
        if [[ $current == "$new" && $(sha "$work/original.php") == "$old" ]] && install_copy "$work/original.php" "$old"; then
            printf 'Pilot kabulü geçmedi. Özgün dosya geri yüklendi. YEDEK=%s\n' "$work" >&2
        elif [[ $current != "$old" ]]; then
            printf 'Otomatik geri dönüş durdu. Hash’leri kontrol edin. YEDEK=%s\n' "$work" >&2
        fi
    fi
    exit "$rc"
}
trap cleanup EXIT

[[ $mode == apply || $mode == rollback ]] || die 'Kullanım: apply | rollback YEDEK'
[[ $(realpath -e "$root") == "$root" && -O $root && -f $target && -O $target &&
   $(realpath -e "$target") == "$target" && $(stat -c %h "$target") == 1 ]] || die 'Staging dosya yolu doğrulanamadı.'
[[ $(sha "$pre") == 83d397e9a5a557b8a7883d52f68870cecef22df06722fc23c73757b460e8d6ff ]] || die 'V2 ön kontrol kaynağı uyuşmuyor.'
"$php_cmd" -r 'exit(PHP_SAPI==="cli" && PHP_MAJOR_VERSION===8 && PHP_MINOR_VERSION===3 && extension_loaded("mysqli") && class_exists("DOMDocument") ? 0 : 1);' || die 'PHP 8.3 CLI, mysqli ve DOM gerekli.'
lock=/home/hellomyt/.hmt-stage-cutover-lock
[[ -d $lock ]] || mkdir -m 700 -- "$lock"
private_dir "$lock" || die 'Staging kilidi doğrulanamadı.'
exec 9<"$lock"
flock -n 9 || die 'Başka bir staging işlemi çalışıyor.'
"$php_cmd" "$pre" "$root" /dev/null | "$php_cmd" -r '
$d=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);
exit(($d["stored_address"]??null)==="https://staging.hellomyturkiye.com" &&
    ($d["table_prefix"]??null)==="wpjm_" && ($d["wordpress_indexing_disabled"]??false) &&
    in_array("hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php",$d["registered_active_plugins"]??[],true) &&
    in_array("hmt-central-core/hmt-central-core.php",$d["registered_active_plugins"]??[],true) ? 0 : 1);' ||
    die 'Staging DB, adresi veya etkin eklentiler doğrulanamadı.'

if [[ $mode == rollback ]]; then
    work=${2:-}
    [[ $# == 2 && $work =~ ^/home/hellomyt/hmt-en-claim\.[A-Za-z0-9]+$ ]] && private_dir "$work" || die 'Geçerli yedek gerekli.'
    [[ $(stat -c %d "$work") == "$(stat -c %d "$target")" && $(sha "$work/original.php") == "$old" &&
       $(sha "$target") == "$new" ]] || die 'Geri dönüş yolu veya hash uyuşmuyor.'
    install_copy "$work/original.php" "$old"
    printf 'Özgün dosya geri yüklendi.\n'
    exit
fi

[[ $# -le 1 && $(sha "$target") == "$old" ]] || die 'Kurulu kaynak hash’i uyuşmuyor.'
work=$(mktemp -d /home/hellomyt/hmt-en-claim.XXXXXXXX)
printf 'YEDEK=%s\n' "$work"
[[ $(stat -c %d "$work") == "$(stat -c %d "$target")" ]] || die 'Atomik işlem için aynı dosya sistemi gerekli.'
cp -p -- "$target" "$work/original.php"
[[ $(sha "$work/original.php") == "$old" ]] || die 'Yedek hash’i uyuşmuyor.'
mkdir -p -- "$work/after/$(dirname "$file")"
cp -p -- "$work/original.php" "$work/after/$file"
cat > "$work/claim.patch" <<'PATCH'
--- a/wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
+++ b/wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
@@ -104,21 +104,49 @@
         return '<a class="hmtfood__claim" href="'.esc_url($url).'">'.
             esc_html($lang === 'en' ? 'Claim this business' : 'İşletmeni Sahiplen').' &rarr;</a>';
     }
-    private static function listing_index() {
-        static $index = null;
-        if (is_array($index)) { return $index; }
+    private static function listing_index($source_language = '') {
+        static $cache = array();
+        if (isset($cache[$source_language])) { return $cache[$source_language]; }
         $index = array();
-        $posts = get_posts(array(
+        $query = array(
             'post_type'=>'at_biz_dir','post_status'=>'publish','numberposts'=>-1,
             'fields'=>'ids','no_found_rows'=>true,
             'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'slug','terms'=>array('zonguldak'),'include_children'=>true)),
-        ));
-        foreach ($posts as $id) {
+        );
+        if ($source_language === 'tr') {
+            $terms = get_terms(array('taxonomy'=>'at_biz_dir-location', 'slug'=>'zonguldak',
+                'lang'=>'tr', 'hide_empty'=>false, 'number'=>2));
+            if (!is_array($terms) || count($terms) !== 1 || !($terms[0] instanceof WP_Term)) { return array(); }
+            $query['tax_query'][0]['field'] = 'term_id';
+            $query['tax_query'][0]['terms'] = array((int)$terms[0]->term_id);
+            $query['lang'] = 'tr';
+            $query['suppress_filters'] = false;
+        }
+        foreach (get_posts($query) as $id) {
             $slug = (string)get_post_field('post_name', (int)$id);
             if (preg_match('/^hmt-zng-(\d{3})-/', $slug, $m)) { $index['ZNG-'.$m[1]] = (int)$id; }
         }
-        return $index;
-    }
+        return $cache[$source_language] = $index;
+    }
+
+    private static function english_catalog_pilot($page_id) {
+        $topic = $_GET['hmt_konu'] ?? null;
+        if ($page_id !== 6985 || !is_string($topic)
+            || !in_array(wp_unslash($topic), array('hearing_aids', 'restaurants'), true)
+            || !is_main_query() || !in_the_loop() || is_preview() || is_feed() || is_embed()
+            || isset($_GET['hmt_dir_preview']) || !self::is_test_site()
+            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
+            return false;
+        }
+        $base = HMT_Central_Core::staging_base_path();
+        $path = wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
+        return $path === $base . '/en/cities/zonguldak/'
+            && pll_get_post_language(6984, 'slug') === 'tr'
+            && pll_get_post_language(6985, 'slug') === 'en'
+            && (int)pll_get_post(6984, 'en') === 6985
+            && (int)pll_get_post(6985, 'tr') === 6984;
+    }
+
     public static function add_claim_links($content) {
         if (!is_string($content) || is_admin()) { return $content; }
         if (is_singular('at_biz_dir')) {
@@ -134,13 +162,14 @@
         if (!is_singular('page') || !str_contains_compat($content, 'hmtfood__list')) { return $content; }
         $page_id=(int)get_queried_object_id();
         if (get_post_field('post_name', $page_id)!=='zonguldak') { return $content; }
-        $lookup = self::listing_index();
+        $english_pilot = self::english_catalog_pilot($page_id);
+        $lookup = self::listing_index($english_pilot ? 'tr' : '');
         $changed = 0;
         $new = preg_replace_callback('~(<article\b[^>]*class="[^"]*\bhmtfood__card\b[^"]*"[^>]*\bid="hmt-zng-(ZNG-\d{3})"[^>]*>)(.*?)(</article>)~s',
-            static function($m) use ($lookup,&$changed) {
+            static function($m) use ($lookup, $english_pilot, &$changed) {
                 $source = $m[2];
                 if (!isset($lookup[$source])) { return $m[0]; }
-                $link = HMT_Listing_Claims_100::link_markup($lookup[$source]);
+                $link = HMT_Listing_Claims_100::link_markup($lookup[$source], $english_pilot ? 'en' : 'tr');
                 if ($link==='') { return $m[0]; }
                 $body=$m[3];
                 // Change only normal listing cards, never featured banners.
PATCH
[[ $(sha "$work/claim.patch") == 5e72d551218259f2e15e059cee112f6833c2fd242c8b6e6bb30885849a70f1e4 ]] || die 'Yama hash’i uyuşmuyor.'
(cd "$work/after" && git apply --check "$work/claim.patch" && git apply "$work/claim.patch")
[[ $(sha "$work/after/$file") == "$new" ]] || die 'Aday hash’i uyuşmuyor.'
"$php_cmd" -l "$work/after/$file"
[[ $(sha "$target") == "$old" ]] || die 'Kaynak hazırlık sırasında değişti.'
cat > "$work/check.php" <<'PHP'
<?php
[$script, $topic, $body, $headers] = $argv;
if (!preg_match('/^x-litespeed-cache:[ \t]*miss[ \t\r]*$/im', file_get_contents($headers))) {
    fwrite(STDERR, "LiteSpeed MISS kanıtı eksik.\n");
    exit(1);
}
libxml_use_internal_errors(true);
$doc = new DOMDocument();
if (!$doc->loadHTML(file_get_contents($body), LIBXML_NONET)) exit(1);
$x = new DOMXPath($doc);
$heading = $x->query('//html')->item(0);
$root = $x->query('//article[@id="post-6985"]');
$cards = $x->query('//*[@id="hmtfood-list"]//article[contains(concat(" ",normalize-space(@class)," ")," hmtfood__card ")]');
$want = $topic === 'hearing_aids' ? [9214,9215,9216]
    : [9153,9166,9156,9154,9155,9157,9158,9159,9160,9161,9162,9163,9164,9165,9189,9167,9168,9169,9170,9171];
$observed = [];
foreach ($cards as $card) {
    $anchors = $x->query('.//a[contains(concat(" ",normalize-space(@class)," ")," hmtfood__claim ")]', $card);
    $href = $anchors->length === 1 ? $anchors->item(0)->getAttribute('href') : '';
    $parts = parse_url($href) ?: [];
    parse_str($parts['query'] ?? '', $args);
    $observed[] = ($parts['scheme'] ?? '') === 'https'
        && ($parts['host'] ?? '') === 'staging.hellomyturkiye.com'
        && ($parts['path'] ?? '') === '/isletme-sahiplen-basvuru/'
        && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
        && is_string($args['listing_id'] ?? null) && ctype_digit($args['listing_id']) ? (int)$args['listing_id'] : null;
}
printf("%s kart=%d listing_id=%s\n", $topic, $cards->length, json_encode($observed));
exit($root->length === 1 && $heading && preg_match('/^en(?:-|$)/i',$heading->getAttribute('lang')) && $observed === $want ? 0 : 1);
PHP
armed=1
install_copy "$work/after/$file" "$new"
for topic in hearing_aids restaurants; do
    probe=$("$php_cmd" -r 'echo bin2hex(random_bytes(12));')
    code=$(curl --silent --show-error --fail --max-time 25 --dump-header "$work/$topic.headers" \
        --output "$work/$topic.html" --write-out '%{http_code}' --header 'Cache-Control: no-cache, no-store' \
        "https://staging.hellomyturkiye.com/en/cities/zonguldak/?hmt_konu=$topic&hmt_probe=$probe")
    [[ $code == 200 ]] || die "$topic HTTP $code"
    "$php_cmd" "$work/check.php" "$topic" "$work/$topic.html" "$work/$topic.headers"
done
armed=0
printf 'İki pilot HTTP kabulü geçti. Kurulu SHA-256: %s\nYEDEK=%s\n' "$(sha "$target")" "$work"
printf '\n=== Sonraki aşama için salt okunur kaynak hash’leri ===\n'
(cd "$root"
 for source in \
    wp-content/plugins/hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php \
    wp-content/plugins/hmt-central-registry/includes/class-hmt-health-first-content.php \
    wp-content/plugins/hmt-hearing-aids-zonguldak/first-render.en.json \
    wp-content/plugins/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php \
    wp-content/plugins/hmt-zonguldak-home-refine/hmt-candidate.php \
    wp-content/plugins/hmt-central-banner/hmt-central-banner.php \
    wp-content/plugins/hmt-central-banner/hmt-candidate.php; do
     if [[ -f $source && $(realpath -e "$source") == "$root/$source" ]]; then sha256sum -- "$source"; else printf 'EKSİK: %s\n' "$source"; fi
 done)
