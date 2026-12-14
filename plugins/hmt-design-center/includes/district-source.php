<?php
/**
 * District row pairing for province sources.
 *
 * Rows are paired by normalized district identity, never by list index.
 * An uncertain match is left unpaired: no other district's text, links or
 * images may be reused.
 */
if (!defined('ABSPATH')) { exit; }

/** Normalize a district name to a shared key (TR/EN proper nouns stay equal). */
function hmt_dc_district_key($name) {
    $name = trim((string) $name);
    if ($name === '') { return ''; }
    if (function_exists('remove_accents')) { $name = remove_accents($name); }
    return sanitize_title($name);
}

/**
 * Pair TR rows with EN rows by identity.
 * Returns a list of array('tr' => row, 'en' => row|null).
 */
function hmt_dc_pair_district_rows($tr_rows, $en_rows) {
    $en_index = array();
    $ambiguous = array();
    foreach ((array) $en_rows as $index => $row) {
        if (!is_array($row)) { continue; }
        $key = hmt_dc_district_key($row['title'] ?? '');
        if ($key === '') { continue; }
        if (isset($en_index[$key])) { $ambiguous[$key] = true; } else { $en_index[$key] = (int) $index; }
    }
    foreach (array_keys($ambiguous) as $key) { unset($en_index[$key]); }
    // Only a generic city-centre convention; no city-specific alias.
    $aliases = array('merkez' => array('central-district', 'central', 'center', 'centre'));
    $pairs = array();
    foreach ((array) $tr_rows as $row) {
        if (!is_array($row)) { continue; }
        $key = hmt_dc_district_key($row['title'] ?? '');
        $match = null;
        if ($key !== '' && isset($en_index[$key])) {
            $match = $en_index[$key];
        } elseif ($key !== '') {
            // Only an unambiguous alias family: duplicates or conflicting rows
            // are discarded together, never collapsed to the first survivor.
            $candidates = array();
            foreach ((array) $en_rows as $index => $candidate) {
                if (!is_array($candidate)) { continue; }
                if (in_array(hmt_dc_district_key($candidate['title'] ?? ''), $aliases[$key] ?? array(), true)) {
                    $candidates[] = (int) $index;
                }
            }
            if (count($candidates) === 1) { $match = $candidates[0]; }
        }
        $pairs[] = array('tr' => $row, 'en' => $match !== null ? $en_rows[$match] : null);
    }
    return $pairs;
}
