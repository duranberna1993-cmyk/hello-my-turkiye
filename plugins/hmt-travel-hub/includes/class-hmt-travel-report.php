<?php
if (!defined('ABSPATH')) exit;
/** Stateless, normalized CSV reporting; no requests, tracking, persistence or conversion claims. */
final class HMT_Travel_Report_040 {
    const MAX_BYTES=524288;
    const MAX_ROWS=5000;
    const PROVIDERS=['bilet','getyourguide'];
    const STATES=['pending','approved','paid','cancelled'];
    const CURRENCIES=['TRY','EUR','USD','GBP'];
    private static function reject(): void { throw new InvalidArgumentException('CSV biçimi, kapsamı veya kayıt bütünlüğü geçersiz.'); }
    private static function date_ok(string $v): bool {
        return preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$v,$m)===1 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }
    private static function rows(string $csv,array $header): array {
        if(strlen($csv)>self::MAX_BYTES || strpos($csv,"\0")!==false || !preg_match('//u',$csv)) self::reject();
        if(substr($csv,0,3)==="\xef\xbb\xbf") $csv=substr($csv,3);
        $fp=fopen('php://memory','w+'); if(!$fp) self::reject();
        try {
            fwrite($fp,$csv);rewind($fp);
            if(fgetcsv($fp,0,',','"','')!==$header) self::reject();
            $out=[];
            while(($row=fgetcsv($fp,0,',','"',''))!==false){
                if($row===[null]) continue;
                if(count($row)!==count($header)||count($out)>=self::MAX_ROWS) self::reject();
                foreach($row as $cell) if(!is_string($cell)||strlen($cell)>128||preg_match('/[\x00-\x1f\x7f]/',$cell)) self::reject();
                $out[]=array_combine($header,$row);
            }
            return $out;
        } finally {fclose($fp);}
    }
    private static function dimension(array $r,array $cities): void {
        if(!self::date_ok($r['date'])||!in_array($r['provider'],self::PROVIDERS,true)||!isset($cities[$r['city']])||!in_array($r['lang'],['tr','en'],true)||!in_array($r['topic'],HMT_Travel_Hub_030::TOPICS,true)) self::reject();
    }
    public static function summarize(?string $clicks,?string $commissions,array $cities,string $month): array {
        if(!preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D',$month)) self::reject();
        if(PHP_INT_SIZE<8) self::reject();
        $out=['clicks'=>null,'commissions'=>null];
        if($clicks!==null){
            $out['clicks']=[];$seen=[];
            foreach(self::rows($clicks,['date','provider','city','lang','topic','clicks']) as $r){
                self::dimension($r,$cities);
                if(!preg_match('/^(0|[1-9][0-9]{0,6})$/D',$r['clicks']))self::reject();
                $k=implode('|',[$r['date'],$r['provider'],$r['city'],$r['lang'],$r['topic']]);
                if(isset($seen[$k]))self::reject();$seen[$k]=true;
                if(substr($r['date'],0,7)!==$month)continue;
                $g=implode('|',[$r['provider'],$r['city'],$r['lang'],$r['topic']]);
                $out['clicks'][$g]=($out['clicks'][$g]??0)+(int)$r['clicks'];
            }
            ksort($out['clicks']);
        }
        if($commissions!==null){
            $out['commissions']=[];$seen=[];
            foreach(self::rows($commissions,['date','provider','record_id','currency','status','amount_minor']) as $r){
                if(!self::date_ok($r['date'])||!in_array($r['provider'],self::PROVIDERS,true)||!preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$r['record_id'])||!in_array($r['currency'],self::CURRENCIES,true)||!in_array($r['status'],self::STATES,true)||!preg_match('/^(0|[1-9][0-9]{0,8})$/D',$r['amount_minor'])) self::reject();
                $k=$r['provider'].'|'.$r['record_id'];if(isset($seen[$k]))self::reject();$seen[$k]=true;
                if(substr($r['date'],0,7)!==$month)continue;
                $g=implode('|',[$r['provider'],$r['currency'],$r['status']]);
                if(!isset($out['commissions'][$g]))$out['commissions'][$g]=['records'=>0,'amount_minor'=>0];
                ++$out['commissions'][$g]['records'];$out['commissions'][$g]['amount_minor']+=(int)$r['amount_minor'];
            }
            ksort($out['commissions']);
        }
        return $out;
    }
    /** Derive totals from validated click groups only; no currency or status mixing. */
    public static function click_breakdown(?array $clicks): ?array {
        if ($clicks===null) return null;
        $out=['total'=>0,'provider'=>[],'city'=>[],'topic'=>[],'lang'=>[]];
        foreach ($clicks as $key=>$value) {
            [$provider,$city,$lang,$topic]=explode('|',$key);
            $out['total']+=$value;
            foreach (['provider'=>$provider,'city'=>$city,'topic'=>$topic,'lang'=>$lang] as $dimension=>$label)
                $out[$dimension][$label]=($out[$dimension][$label]??0)+$value;
        }
        foreach (['provider','city','topic','lang'] as $dimension) {ksort($out[$dimension]);arsort($out[$dimension],SORT_NUMERIC);}
        return $out;
    }
    public static function amount(int $v): string {return intdiv($v,100).','.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);}
}
