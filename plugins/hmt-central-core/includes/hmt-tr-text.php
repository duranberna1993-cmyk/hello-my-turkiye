<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Turkish proper-noun suffix helper for every province.
 * Cases: da (locative), dan (ablative), in (genitive), a (dative), i (accusative).
 * Handles vowel harmony, the y/n buffer and consonant assimilation.
 */
if (!function_exists('hmt_tr_locative')) {
    function hmt_tr_locative(string $name, string $case = 'da'): string {
        $name = trim($name);
        if ($name === '') { return ''; }
        $lower = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        $chars = preg_split('//u', $lower, -1, PREG_SPLIT_NO_EMPTY);
        if (!$chars) { return $name . '’da'; }
        $last_char = end($chars);
        $hard_consonants = array('f','s','t','k','ç','ş','h','p');
        $hard = in_array($last_char, $hard_consonants, true);
        $back_vowels = array('a','ı','o','u');
        $front_vowels = array('e','i','ö','ü');
        $vowels = array_merge($back_vowels, $front_vowels);
        $ends_vowel = in_array($last_char, $vowels, true);
        $last_vowel = 'a';
        for ($i = count($chars) - 1; $i >= 0; $i--) {
            if (in_array($chars[$i], $vowels, true)) {
                $last_vowel = $chars[$i];
                break;
            }
        }
        $front = in_array($last_vowel, $front_vowels, true);
        if ($case === 'dan') {
            return $name . '’' . ($hard ? 't' : 'd') . ($front ? 'en' : 'an');
        }
        if ($case === 'in') {
            $buf = $ends_vowel ? 'n' : '';
            $v_map = array('a'=>'ı','ı'=>'ı','e'=>'i','i'=>'i','o'=>'u','u'=>'u','ö'=>'ü','ü'=>'ü');
            return $name . '’' . $buf . ($v_map[$last_vowel] ?? 'ı') . 'n';
        }
        if ($case === 'a') {
            return $name . '’' . ($ends_vowel ? 'y' : '') . ($front ? 'e' : 'a');
        }
        if ($case === 'i') {
            $v_map = array('a'=>'ı','ı'=>'ı','e'=>'i','i'=>'i','o'=>'u','u'=>'u','ö'=>'ü','ü'=>'ü');
            return $name . '’' . ($ends_vowel ? 'y' : '') . ($v_map[$last_vowel] ?? 'ı');
        }
        return $name . '’' . ($hard ? 't' : 'd') . ($front ? 'e' : 'a');
    }
}
