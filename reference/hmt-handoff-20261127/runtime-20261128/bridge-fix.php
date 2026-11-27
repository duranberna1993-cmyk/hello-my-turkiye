<?php
// Transform only the reviewed staging bridge revision. This script never writes to WordPress.
if ($argc !== 2) exit(2);
$before = file_get_contents($argv[1]);
if ($before === false || hash('sha256',$before)!=='a4ad8ee24c8b10499514dfde57ebbcfc32438d2041bd49a588a1664ed5e140a9') exit(3);
$lookups = <<<'OLD'
        $root = get_term_by('slug', $city, 'at_biz_dir-location');
        $cat = get_term_by('slug', self::TOPICS[$topic]['cat'], 'at_biz_dir-category');
OLD;
$scoped = <<<'NEW'
        $source_language = self::catalog_source_language($city,$topic,$preview);
        $term = static function ($slug,$taxonomy) use ($source_language) {
            if ($source_language === '') {
                return get_term_by('slug',$slug,$taxonomy);
            }
            // Resolve term identities in the same verified source language as the posts.
            // The current EN language can otherwise hide both source taxonomies.
            $matches = get_terms(array(
                'taxonomy'=>$taxonomy,'slug'=>$slug,'lang'=>$source_language,
                'hide_empty'=>false,'number'=>2,
            ));
            return is_array($matches) && count($matches)===1 && $matches[0] instanceof WP_Term
                ? $matches[0] : false;
        };
        $root = $term($city,'at_biz_dir-location');
        $cat = $term(self::TOPICS[$topic]['cat'],'at_biz_dir-category');
NEW;
$assignment = "        \$source_language = self::catalog_source_language(\$city,\$topic,\$preview);\n";
if (substr_count($before,$lookups)!==1 || substr_count($before,$assignment)!==1) exit(4);
$after = str_replace($lookups,$scoped,str_replace($assignment,'',$before));
echo $after;
