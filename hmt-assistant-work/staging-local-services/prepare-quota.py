from pathlib import Path
import os
root=Path(os.environ['HMT_AS_STAGE'])
source=root/'prepared/hmt-asistan-sohbet.php'
s=source.read_text()
start=s.index(' static function quotas($s){')
end=s.index('\n static function respond(',start)
change=""" static function quotas($s){
  global $wpdb;
  $ip=$_SERVER['REMOTE_ADDR']??'';
  if(!filter_var($ip,FILTER_VALIDATE_IP))return false;
  $table=self::table();
  $engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$table));
  if(strcasecmp((string)$engine,'InnoDB')!==0)return false;
  $now=time();$date=gmdate('Y-m-d',$now);$dayEnd=strtotime($date.' UTC')+86400;$minute=(int)floor($now/60);
  $hash=hash_hmac('sha256',$date.'|'.$ip,wp_salt('auth'));
  if($wpdb->query('START TRANSACTION')===false)return false;
  try{
   $ok=self::reserve('m:'.$minute.':'.$hash,min(5,max(1,(int)$s['minute'])),($minute+1)*60+60)
    && self::reserve('d:'.$date.':'.$hash,min(50,max(1,(int)$s['day'])),$dayEnd+3600)
    && self::reserve('g:'.$date,min(200,max(1,(int)$s['total'])),$dayEnd+3600);
   if($ok&&$wpdb->query('COMMIT')!==false)return true;
   $wpdb->query('ROLLBACK');return false;
  }catch(Throwable $e){$wpdb->query('ROLLBACK');return false;}
 }
"""
(root/'prepared/quota-chat.php').write_text(s[:start]+change+s[end:])
