<?php
// Offline fixture for install.php's rollback function. No site or database.
define('ABSPATH', __DIR__.'/');
function out($line){ echo 'OUT '.$line."\n"; }
function err($line){ echo 'ERR '.$line."\n"; }
function sha($file){ return hash_file('sha256',$file); }
$target=$argv[1]??'/workspace/install.php';
if(is_dir($target)) $target=rtrim($target,'/').'/install.php';
if(!is_file($target)){ echo "SKIP install.php bu ağaçta yok\n"; exit(0); }
$source=file_get_contents($target);
$start=strpos($source,'function do_rollback(');
if($start===false){ fwrite(STDERR,"FAIL do_rollback not found\n"); exit(1); }
$depth=0;$end=null;
for($i=strpos($source,'{',$start);$i<strlen($source);$i++){
    if($source[$i]==='{')$depth++;
    elseif($source[$i]==='}'){$depth--;if($depth===0){$end=$i+1;break;}}
}
eval(substr($source,$start,$end-$start));
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
$root=sys_get_temp_dir().'/hmt-rb-'.getmypid();
$content=$root.'/wp-content';
$backup=$root.'/backup';
@mkdir($content.'/plugins',0777,true);
@mkdir($backup.'/files/plugins',0777,true);
$rel='plugins/example.php';
file_put_contents($content.'/'.$rel,"before\n");
file_put_contents($backup.'/files/'.$rel,"before\n");
$record=['files'=>[
  ['path'=>$rel,'existed'=>true,'before'=>hash('sha256',"before\n"),'after'=>hash('sha256',"after\n"),'sha256'=>hash('sha256',"before\n"),'mode'=>0644],
  ['path'=>'plugins/new.php','existed'=>false,'before'=>null,'after'=>hash('sha256',"new\n"),'sha256'=>null,'mode'=>null],
]];
file_put_contents($backup.'/backup.json',json_encode($record));
file_put_contents($content.'/'.$rel,"after\n");
file_put_contents($content.'/plugins/new.php',"new\n");
check(do_rollback($backup,$content,false,$root)===0,'rollback succeeds');
check(file_get_contents($content.'/'.$rel)==="before\n",'existing file restored byte for byte');
check(!file_exists($content.'/plugins/new.php'),'file that did not exist before is removed');
// A user edit after install is never overwritten without --force.
file_put_contents($content.'/'.$rel,"after\n");
file_put_contents($content.'/'.$rel,"user change\n");
check(do_rollback($backup,$content,false,$root)===1,'conflict refused');
check(file_get_contents($content.'/'.$rel)==="user change\n",'conflicting file untouched');
check(do_rollback($root.'/missing',$content,false,$root)===1,'missing backup refused');
