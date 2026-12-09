<?php
// 4.1: read-only, selected-term business inventory, no mapping approval.
define('ABSPATH','/');
function add_action(...$x) {}
function taxonomy_exists($x) { return $GLOBALS['taxonomy'] ?? true; }
function post_type_exists($x) { return $GLOBALS['posttype'] ?? true; }
function get_term($id,$tax) { return (object)array('term_id'=>$id); }
function is_wp_error($x) { return false; }
function get_the_title($id) { return 'Example '.$id; }
class WP_Query {
 public $found_posts; public $posts;
 public function __construct($args) {
  $GLOBALS['queries'][]=$args;
  $this->found_posts=array('publish'=>3,'draft'=>2,'pending'=>1,'private'=>0)[$args['post_status']];
  $this->posts=$args['post_status']==='publish' ? array(7,8) : array();
 }
}
require dirname(__DIR__).'/includes/directorist-audit.php';
$cls='HMT_IP_Directorist_Audit_370';
foreach (array(0,-5) as $id) { if ($cls::business_inventory($id)['status']!=='unavailable') exit(1); }
$GLOBALS['posttype']=false;
if ($cls::business_inventory(12)['status']!=='unavailable') exit(2);
$GLOBALS['posttype']=true; $GLOBALS['queries']=array();
$r=$cls::business_inventory(12,999);
if ($r['status']!=='counted_unverified' || $r['published']!==3 || $r['draft']!==2 ||
    $r['pending']!==1 || $r['private']!==0 || count($r['samples'])!==2 || $r['verified']!==false) exit(3);
if (count($GLOBALS['queries'])!==4) exit(4);
foreach ($GLOBALS['queries'] as $q) {
 if ($q['tax_query'][0]['include_children']!==false || $q['tax_query'][0]['terms']!==array(12) ||
     $q['fields']!=='ids' || $q['posts_per_page']>20 || $q['post_type']!=='at_biz_dir') exit(5);
}
echo "PASS on-demand bounded inventory, four statuses, direct-term only, no verification\n";
