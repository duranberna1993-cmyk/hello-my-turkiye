from pathlib import Path
import os
root=Path(os.environ['HMT_AS_STAGE'])
orig=root/'original'
stage=root/'prepared'
stage.mkdir()
php=(orig/'hmt-asistan-sohbet.php').read_text()
js=(orig/'chat.js').read_text()
def replace_once(text, before, after):
    if text.count(before)!=1: raise SystemExit('PATCH_ANCHOR_FAILED: '+before[:80])
    return text.replace(before,after,1)
php=replace_once(php,'Version: 0.1.4','Version: 0.1.5')
php=replace_once(php,'final class HMT_Assistant_Chat_010 {',"require_once __DIR__.'/local-services.php';\nfinal class HMT_Assistant_Chat_010 {")
php=replace_once(php,"static function ready($s){return self::scoped()&&!empty($s['enabled'])&&!empty($s['free_confirmed'])&&is_string($s['token'])&&preg_match('/^[a-f0-9]{64}$/D',$s['token'])===1;}","static function ready($s){return HMT_Assistant_Local_Services::scoped()&&!empty($s['enabled']);}")
needle="if(!self::quotas($s))return self::respond(['code'=>'limit'],429);"
php=replace_once(php,needle,needle+"""
 $local=HMT_Assistant_Local_Services::reply(trim($d['message']),$city,$topic,$lang);
 if($local!==null)return self::respond($local);
 // No model calls until a staging provider entitlement and quota reservation are wired.
 return self::respond(['answer'=>$lang==='en'?'I do not have verified information for this request. Choose a city and a guide topic, or ask for a verified booking link.':'Bu istek için doğrulanmış bilgi bulamadım. Bir şehir ve rehber konusu seçebilir veya doğrulanmış rezervasyon bağlantısı isteyebilirsiniz.','lang'=>$lang,'city'=>null,'topic'=>null,'verified'=>false,'url'=>null]);
""")
# Preserve the prior Worker block in the private rollback copy only.
start=php.index(' $resp=wp_safe_remote_post(self::API,')
end=php.index(' static function admin_menu()', start)
php=php[:start]+' }\n'+php[end:]
php=replace_once(php,"plugins_url('chat.js',__FILE__),[],'0.1.4'","plugins_url('chat.js',__FILE__),[],'0.1.5'")
js=replace_once(js,"function msg(text,user=false,url=null,replyLang=lang.value,remember=true){",r"""function safeBooking(value){
 if(!value||typeof value.url!=='string'||typeof value.host!=='string'||typeof value.label!=='string'||value.label.length>130)return null;
 try{const u=new URL(value.url);return u.protocol==='https:'&&u.hostname===value.host&&u.host===u.hostname&&!u.username&&!u.password&&!u.hash?{url:u.href,host:u.hostname,label:value.label}:null;}catch{return null;}
}
function msg(text,user=false,url=null,replyLang=lang.value,remember=true,booking=null){""")
js=replace_once(js,"el.append(a);}log.append(el);","""el.append(a);}
const safe=!user&&safeBooking(booking);
if(safe){const a=document.createElement('a');a.href=safe.url;a.textContent=safe.label;a.rel='sponsored nofollow noopener noreferrer';el.append(a);}
log.append(el);""")
js=replace_once(js,"url:validUrl(url)?url:null,lang:replyLang","url:validUrl(url)?url:null,lang:replyLang,booking:safe||null")
js=replace_once(js,"lang:x.lang==='en'?'en':'tr'}","lang:x.lang==='en'?'en':'tr',booking:safeBooking(x.booking)}")
js=replace_once(js,"msg(d.answer,false,d.url,replyLang);","msg(d.answer,false,d.url,replyLang,true,d.booking);")
js=replace_once(js,"msg(m.text,m.user,m.url,m.lang,false);","msg(m.text,m.user,m.url,m.lang,false,m.booking);")
(stage/'hmt-asistan-sohbet.php').write_text(php)
(stage/'chat.js').write_text(js)
(stage/'local-services.php').write_bytes((root/'local-services.php').read_bytes())
