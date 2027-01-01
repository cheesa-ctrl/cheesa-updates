<?php

/**
 * Cards of editors and reviewers, from the two lists in the dashboard.
 */

namespace Meridian;

class Board
{
    const LINKS = ['orcid' => 'ORCID', 'scholar' => 'Google Scholar', 'scopus' => 'Scopus', 'sinta' => 'SINTA'];
    /** Common country names in place of the long ISO names. */
    const SHORT = ['KR' => 'South Korea', 'TW' => 'Taiwan', 'VN' => 'Vietnam', 'IR' => 'Iran', 'RU' => 'Russia', 'TZ' => 'Tanzania', 'SY' => 'Syria', 'LA' => 'Laos', 'BO' => 'Bolivia', 'VE' => 'Venezuela', 'MD' => 'Moldova', 'PS' => 'Palestine', 'BN' => 'Brunei'];

    public static function rows($json)
    {
        $d = json_decode((string) $json, true);
        return is_array($d) ? array_values(array_filter($d, function ($r) { return is_array($r) && trim((string) ($r['name'] ?? '')) !== ''; })) : [];
    }

    /** People as sent by the dashboard, reduced to known fields and safe addresses. */
    public static function clean($json)
    {
        $d = json_decode((string) $json, true); $out = [];
        $web = function ($v) { $v = trim((string) $v); return strlen($v) <= 600 && preg_match('#^https?://[^\s"<>\']+$#i', $v) ? $v : ''; };
        foreach (array_slice(is_array($d) ? $d : [], 0, 400) as $r) {
            if (!is_array($r)) continue;
            $t = function ($k, $max = 250) use ($r) { return is_scalar($r[$k] ?? '') ? mb_substr(trim(strip_tags((string) ($r[$k] ?? ''))), 0, $max) : ''; };
            $p = ['name' => $t('name'), 'role' => $t('role'), 'aff' => $t('aff', 400), 'cc' => preg_match('/^[A-Z]{2}$/', $t('cc')) ? $t('cc') : '', 'photo' => self::photo($t('photo', 600))];
            $p['orcid'] = preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', $t('orcid'), $m) ? 'https://orcid.org/' . strtoupper($m[1]) : '';
            foreach (['scholar', 'scopus', 'sinta'] as $k) $p[$k] = $web($t($k, 600));
            $p['other'] = implode("\n", array_filter(array_map($web, explode("\n", $t('other', 4000)))));
            if (implode('', $p) !== '') $out[] = array_filter($p, 'strlen');
        }
        return json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Shared Google Drive links become links to the picture itself. */
    private static function photo($v)
    {
        if (preg_match('#^https://drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^\s]*&)?id=)([\w-]{10,})#', $v, $m)) return 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w600';
        return preg_match('#^https?://[^\s"<>\']+$#i', $v) ? $v : '';
    }

    /** Editors: people with the same role are shown together below the name of the role. */
    public static function page($rows, $reviewers = false)
    {
        $roles = array_map(function ($r) { return trim((string) ($r['role'] ?? '')); }, $rows); $kinds = count(array_unique($roles));
        if ($reviewers || $kinds === count($roles) || $kinds === 1) return self::cards($rows);
        $groups = []; $out = '';
        foreach ($rows as $n => $r) { $r['role'] = ''; $groups['r:' . $roles[$n]][] = $r; }
        foreach ($groups as $role => $list) $out .= ($role !== 'r:' ? '<h2 class="md-role">' . View::e(substr($role, 2)) . '</h2>' : '') . self::cards($list);
        return $out;
    }

    public static function cards($rows)
    {
        $e = ['Meridian\View', 'e']; $out = '<ul class="md-people">';
        foreach ($rows as $r) {
            $r += ['role' => '', 'aff' => '', 'cc' => '', 'photo' => '', 'other' => '']; $ini = ''; $l = '';
            foreach (array_slice(preg_split('/\s+/u', preg_replace('/^((prof|dr|ir|assoc|mr|mrs|ms|apt|drs)\b\.?\s*)+/iu', '', $r['name'])) ?: [], 0, 2) as $w) $ini .= mb_strtoupper(mb_substr($w, 0, 1));
            foreach (self::LINKS as $k => $t) if (!empty($r[$k])) $l .= '<a href="' . $e($r[$k]) . '" target="_blank" rel="noopener">' . $t . '</a>';
            foreach (array_filter(explode("\n", (string) $r['other'])) as $u) $l .= '<a href="' . $e($u) . '" target="_blank" rel="noopener">' . $e(preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST))) . '</a>';
            $out .= '<li><span class="md-face">' . ($r['photo'] ? '<img src="' . $e($r['photo']) . '" alt="" loading="lazy" referrerpolicy="no-referrer">' : '<b aria-hidden="true">' . $e($ini) . '</b>') . '</span><div>'
                . ($r['role'] ? '<span class="md-duty">' . $e($r['role']) . '</span>' : '') . '<strong>' . $e($r['name']) . '</strong>' . ($r['aff'] ? '<span class="md-aff">' . $e($r['aff']) . '</span>' : '')
                . ($r['cc'] ? '<span class="md-cc"><img src="https://flagcdn.com/w40/' . $e(strtolower($r['cc'])) . '.png" alt="" width="20" height="14" loading="lazy">' . $e(Compat::country($r['cc'])) . '</span>' : '')
                . ($l ? '<span class="md-ids">' . $l . '</span>' : '') . '</div></li>';
        }
        return $out . '</ul>';
    }
}
