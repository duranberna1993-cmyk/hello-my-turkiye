<?php
if (!defined('ABSPATH')) exit;

final class HMT_Assistant_Ranking {
    public static function priority($rows, string $today): array {
        $ranks = array('curated'=>0,'sponsor'=>1,'monthly'=>2);
        $out = array();
        foreach ($rows as $row) {
            $id=(int)($row['id']??0); $type=$row['type']??'';
            if ($id<1 || !isset($ranks[$type])) continue;
            if ($type !== 'curated') {
                $start=(string)($row['start']??''); $end=(string)($row['end']??'');
                if (empty($row['verified']) || !self::ymd($start) || !self::ymd($end) || $today<$start || $today>$end) continue;
            }
            if (!isset($out[$id]) || $ranks[$type]<$out[$id]['rank']) $out[$id]=array('rank'=>$ranks[$type],'placement'=>$type);
        }
        return $out;
    }

    private static function ymd(string $value): bool {
        return preg_match('/\A\d{8}\z/D',$value) && checkdate((int)substr($value,4,2),(int)substr($value,6,2),(int)substr($value,0,4));
    }

    public static function top_five(iterable $eligible, array $priority): array {
        $short=array();
        foreach ($eligible as $row) {
            $id=(int)$row['id'];
            if (isset($short[$id])) continue;
            $p=$priority[$id]??array('rank'=>3,'placement'=>'free');
            $short[$id]=array('id'=>$id,'name'=>$row['name'],'placement'=>$p['placement'],'rank'=>$p['rank']);
            uasort($short,static function($a,$b){return ($a['rank']<=>$b['rank']) ?: ($a['id']<=>$b['id']);});
            if (count($short)>5) array_pop($short);
        }
        return array_values(array_map(static function($row){unset($row['rank']);return $row;},$short));
    }

    public static function banner_rows(string $city, string $category): array {
        if (!is_callable(array('HMTB_Planner','group_with_live_bookings'))) return array();
        $targets=array(
            'ekonomi-ve-osb'=>array('ekonomi','ekonomi_ve_osb'),
            'dis-sagligi'=>array('dis_sagligi','dis_hekimligi'),
            'ozel-klinikler'=>array('ozel_klinikler'),
            'isitme-cihazlari'=>array('isitme_cihazlari'),
        );
        $aliases=$targets[$category]??array(str_replace('-','_',$category));
        $rows=array();
        foreach ((array)HMTB_Planner::TOPICS as $topic) {
            $normalized=sanitize_title(str_replace('_','-',$topic));
            $key=str_replace('-','_',$normalized);
            if (!in_array($key,$aliases,true)) continue;
            foreach (array('top','bottom') as $position) {
                $option='hmtcb_v13_group_'.sanitize_key($city).'_'.sanitize_key($topic).'_'.$position;
                $saved=get_option($option,array());
                $resolved=HMTB_Planner::group_with_live_bookings($saved,$city,$topic,$position);
                $rows=array_merge($rows,is_array($resolved)?$resolved:(is_array($saved)?$saved:array()));
            }
        }
        return $rows;
    }
}
