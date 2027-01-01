<?php

/**
 * Published articles as plain rows for the cards of the home page. The same queries work in OJS 3.2 to 3.5.
 */

namespace Octavo;

class Articles
{
    const FROM = 'FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.context_id = ? AND s.status = 3';

    public static function plain($v) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#<(br|/p|/li|/h\d)\b[^>]*>#i', ' ', (string) $v)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
    public static function cut($t, $n) { return mb_strlen($t) <= $n ? $t : rtrim(preg_replace('/\s+\S*$/u', '', mb_substr($t, 0, $n)), ' ,;:.') . '…'; }

    /** Numbers of the newest articles, of one issue or of the whole journal. */
    public static function latest($cid, $n, $issue = 0)
    {
        $n = max(1, min(60, (int) $n)); $a = [(int) $cid]; $w = '';
        if ($issue) {
            $a[] = (int) $issue; $one = Compat::select('SELECT * FROM publications LIMIT 1', []);
            $w = $one && array_key_exists('issue_id', $one[0]) ? ' AND p.issue_id = ?' : " AND EXISTS (SELECT 1 FROM publication_settings i WHERE i.publication_id = p.publication_id AND i.setting_name = 'issueId' AND i.setting_value = ?)";
            if (strpos($w, 'EXISTS')) $a[1] = (string) $a[1];
        }
        return array_map('intval', array_column(Compat::select('SELECT s.submission_id AS id ' . self::FROM . $w . ' ORDER BY p.date_published DESC, s.submission_id DESC LIMIT ' . $n, $a), 'id'));
    }

    /** The article behind "12", "article/view/12" or a full address of it; 0 when there is none. */
    public static function find($cid, $t)
    {
        $t = trim((string) $t);
        if (preg_match('#article/view/([^/?\#]+)#', $t, $m)) $t = rawurldecode($m[1]);
        if ($t === '' || strlen($t) > 120) return 0;
        $r = Compat::select('SELECT s.submission_id AS id ' . self::FROM . (ctype_digit($t) ? ' AND s.submission_id = ?' : ' AND p.url_path = ?'), [(int) $cid, ctype_digit($t) ? (int) $t : $t]);
        return $r ? (int) $r[0]['id'] : 0;
    }

    /** [['title', 'url', 'date', 'section', 'text', 'authors', 'image', 'alt', 'doi'], …] in the order of $ids. */
    public static function rows($cid, $ids, $plugin)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids)))); if (!$ids) return [];
        $pub = []; $out = []; $who = []; $w = $plugin->ocWidgets();
        foreach (Compat::select('SELECT s.submission_id AS id, p.publication_id AS pid, p.section_id AS sec, p.date_published AS d, p.url_path AS u ' . self::FROM . ' AND s.submission_id IN (' . implode(',', $ids) . ')', [(int) $cid]) as $r) $pub[$r['id']] = $r;
        if (!$pub) return [];
        $pids = array_map('intval', array_column($pub, 'pid'));
        $t = $w->texts('publication_settings', 'publication_id', $pids, ['title', 'prefix', 'subtitle', 'abstract', 'coverImage']);
        $sec = $w->texts('section_settings', 'section_id', array_column($pub, 'sec'), ['title']);
        $au = Compat::select('SELECT author_id AS id, publication_id AS pid FROM authors WHERE publication_id IN (' . implode(',', $pids) . ') ORDER BY seq, author_id', []);
        $n = $w->texts('author_settings', 'author_id', array_column($au, 'id'), ['givenName', 'familyName']);
        foreach ($au as $a) $who[$a['pid']][] = self::plain(($n[$a['id']]['givenName'] ?? '') . ' ' . ($n[$a['id']]['familyName'] ?? ''));
        $r = Compat::request(); $dir = $r->getBaseUrl() . '/' . Compat::filesPath($cid) . '/';
        // the DOI: in the publication itself, or in its own table since OJS 3.4
        $doi = []; $f = Compat::select('SELECT * FROM publications LIMIT 1', []);
        if ($f && array_key_exists('doi_id', $f[0])) foreach (Compat::select('SELECT p.publication_id AS pid, d.doi AS v FROM publications p JOIN dois d ON d.doi_id = p.doi_id WHERE p.publication_id IN (' . implode(',', $pids) . ')', []) as $x) $doi[$x['pid']] = $x['v'];
        else foreach (Compat::select("SELECT publication_id AS pid, setting_value AS v FROM publication_settings WHERE setting_name = 'pub-id::doi' AND publication_id IN (" . implode(',', $pids) . ')', []) as $x) $doi[$x['pid']] = $x['v'];
        foreach ($ids as $id) {
            if (!($p = $pub[$id] ?? null)) continue;
            $q = $t[$p['pid']] ?? []; $a = array_values(array_filter($who[$p['pid']] ?? [])); $c = self::cover($q['coverImage'] ?? ''); $ts = strtotime((string) $p['d']);
            $out[] = ['id' => $id, 'title' => self::plain(trim(($q['prefix'] ?? '') . ' ' . ($q['title'] ?? '')) . (empty($q['subtitle']) ? '' : ': ' . $q['subtitle'])),
                'url' => Compat::pageUrl($r, 'article', 'view', [(string) $p['u'] !== '' ? $p['u'] : $id]), 'day' => $ts ? date('Y-m-d', $ts) : '', 'date' => $ts ? date('j M Y', $ts) : '',
                'section' => self::plain($sec[$p['sec']]['title'] ?? ''), 'text' => self::plain($q['abstract'] ?? ''), 'authors' => count($a) > 3 ? $a[0] . ', ' . $a[1] . ' et al.' : implode(', ', $a),
                'image' => $c[0] === '' ? '' : $dir . rawurlencode($c[0]), 'alt' => $c[1], 'doi' => preg_match('#^10\.\S+$#', (string) ($doi[$p['pid']] ?? '')) ? $doi[$p['pid']] : ''];
        }
        return $out;
    }

    /** OJS 3.2 stores the cover as a PHP array, later versions as JSON. */
    private static function cover($v)
    {
        $x = json_decode((string) $v, true);
        if (!is_array($x)) $x = @unserialize((string) $v, ['allowed_classes' => false]);
        return is_array($x) && !empty($x['uploadName']) ? [basename((string) $x['uploadName']), (string) ($x['altText'] ?? '')] : ['', ''];
    }
}
