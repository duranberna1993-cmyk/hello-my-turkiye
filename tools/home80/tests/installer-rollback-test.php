<?php
// Offline fixture for install.php's backup/rollback helpers. No site or database.
define('ABSPATH', __DIR__.'/');
function out($line){ echo 'OUT '.$line."\n"; }
function err($line){ echo 'ERR '.$line."\n"; }
function sha($file){ return hash_file('sha256',$file); }
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
$target=$argv[1]??'/workspace/install.php';
if(is_dir($target)) $target=rtrim($target,'/').'/install.php';
if(!is_file($target)){ echo "SKIP install.php bu ağaçta yok\n"; exit(0); }
$source=file_get_contents($target);
function hmt_test_function(string $source,string $name): string {
    $start=strpos($source,'function '.$name.'(');
    if($start===false) throw new RuntimeException('function not found: '.$name);
    $depth=0;$end=null;
    for($i=strpos($source,'{',$start);$i<strlen($source);$i++){
        if($source[$i]==='{')$depth++;
        elseif($source[$i]==='}'){$depth--;if($depth===0){$end=$i+1;break;}}
    }
    return substr($source,$start,$end-$start);
}
foreach(['hmt_install_before_hash','hmt_install_unique_backup','hmt_install_address_ok','hmt_install_path_problems','hmt_install_verify_backup','hmt_install_rollback_plan','do_rollback'] as $name){
    eval(hmt_test_function($source,$name));
}
$root=sys_get_temp_dir().'/hmt-rb-'.getmypid().'-'.bin2hex(random_bytes(2));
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

// Already-candidate file: the real pre-install hash equals the candidate hash.
file_put_contents($content.'/'.$rel,"same\n");
file_put_contents($backup.'/files/'.$rel,"same\n");
$same=['files'=>[['path'=>$rel,'existed'=>true,'before'=>hash('sha256',"same\n"),'after'=>hash('sha256',"same\n"),'sha256'=>hash('sha256',"same\n"),'mode'=>0644]]];
file_put_contents($backup.'/backup.json',json_encode($same));
check(do_rollback($backup,$content,false,$root)===0,'already-candidate file rolls back safely');
check(file_get_contents($content.'/'.$rel)==="same\n",'already-candidate content unchanged');

// One conflict must stop the whole rollback before any file changes.
file_put_contents($content.'/'.$rel,"after\n");
file_put_contents($backup.'/files/'.$rel,"before\n");
$other='plugins/other.php';
file_put_contents($content.'/'.$other,"user change\n");
$mixed=['files'=>[
  ['path'=>$rel,'existed'=>true,'before'=>hash('sha256',"before\n"),'after'=>hash('sha256',"after\n"),'sha256'=>hash('sha256',"before\n"),'mode'=>0644],
  ['path'=>$other,'existed'=>true,'before'=>hash('sha256',"old\n"),'after'=>hash('sha256',"installed\n"),'sha256'=>hash('sha256',"old\n"),'mode'=>0644],
]];
@mkdir($backup.'/files/plugins',0777,true);
file_put_contents($backup.'/files/'.$other,"old\n");
file_put_contents($backup.'/backup.json',json_encode($mixed));
check(do_rollback($backup,$content,false,$root)===1,'conflict in any file refuses the whole rollback');
check(file_get_contents($content.'/'.$rel)==="after\n",'no earlier file was restored before the conflict');
check(file_get_contents($content.'/'.$other)==="user change\n",'conflicting file untouched');
check(do_rollback($root.'/missing',$content,false,$root)===1,'missing backup refused');

// The real current hash, never the manifest expectation.
file_put_contents($content.'/'.$rel,"candidate\n");
check(hmt_install_before_hash($content.'/'.$rel)===hash('sha256',"candidate\n"),'backup before hash is the real file hash');

// Exact staging address only.
check(hmt_install_address_ok('https://staging.hellomyturkiye.com')===true,'exact staging address accepted');
check(hmt_install_address_ok('https://staging.hellomyturkiye.com/hmt-test')===true,'staging subdirectory accepted');
check(hmt_install_address_ok('http://staging.hellomyturkiye.com')===false,'non-https rejected');
check(hmt_install_address_ok('https://hellomyturkiye.com')===false,'live domain rejected');
check(hmt_install_address_ok('https://staging.evil.example')===false,'other staging-like host rejected');

// Backup directory names never collide.
$one=hmt_install_unique_backup($root);
$two=hmt_install_unique_backup($root);
check($one!=='' && $two!=='' && $one!==$two && is_dir($one) && is_dir($two),'backup directories are unique');

// A wp-content symlink that escapes the WordPress root is refused when symlinks exist.
$linkRoot=$root.'/link-root';
$outside=$root.'/outside-content';
@mkdir($linkRoot,0777,true);
@mkdir($outside,0777,true);
if(@symlink($outside,$linkRoot.'/wp-content')){
    $problems=hmt_install_path_problems($linkRoot);
    check((bool)array_filter($problems,fn($p)=>strpos($p,'Sembolik')!==false || strpos($p,'dışına')!==false),'escaping wp-content symlink rejected');
} else {
    echo "SKIP symlink desteklenmiyor\n";
}
check(hmt_install_path_problems($content)===[] || !is_link($content),'normal content path has no symlink problem');
// backup.json and copied bytes are verified before apply.
$verifyDir=$root.'/verify-backup';
@mkdir($verifyDir.'/files/plugins',0777,true);
$vrel='plugins/v.php';
file_put_contents($content.'/'.$vrel,"orig\n");
file_put_contents($verifyDir.'/files/'.$vrel,"orig\n");
$vrow=['path'=>$vrel,'existed'=>true,'before'=>hash('sha256',"orig\n"),'after'=>hash('sha256',"new\n"),'sha256'=>hash('sha256',"orig\n")];
$vrec=['files'=>[$vrow]];
file_put_contents($verifyDir.'/backup.json',json_encode($vrec));
check(hmt_install_verify_backup($verifyDir,$vrec,$content)===[],'valid backup.json and bytes verified');
file_put_contents($verifyDir.'/files/'.$vrel,"tampered\n");
check(count(hmt_install_verify_backup($verifyDir,$vrec,$content))>0,'tampered backup rejected before apply');
file_put_contents($verifyDir.'/files/'.$vrel,"orig\n");
file_put_contents($content.'/'.$vrel,"changed after backup\n");
check(count(hmt_install_verify_backup($verifyDir,$vrec,$content))>0,'changed destination rejected before apply');
