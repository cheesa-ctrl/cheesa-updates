<?php

/**
 * Sidebar widgets, filled from the data in OJS and from the dashboard.
 * The queries are plain SQL because the classes that hold this data differ between OJS 3.2 and 3.5.
 */

namespace Meridian;

class Widgets
{
    const PREFIX = 'meridianwidget';
    const LIST = [
        'issue' => 'Journal issue (cover)', 'actions' => 'Quick actions (buttons and social media)', 'menu' => 'Journal menu (with icons)', 'diversity' => 'Author diversity',
        'news' => 'News (announcements)', 'keywords' => 'Keywords cloud', 'popular' => 'Most accessed', 'editorial' => 'Editorial board', 'volumes' => 'Published volumes',
        'visitors' => 'Visitors (OJS statistics)', 'scholar' => 'Google Scholar citations', 'scopus' => 'Scopus citations', 'poster' => 'Poster or flyer',
    ];
    const CACHED = ['keywords', 'popular', 'visitors', 'top'];
    const AT_SUBMISSION = 1048585, AT_PUBLICATION = 1048588, AT_JOURNAL = 256, PUBLISHED = 3;

    private $plugin;

    public function __construct($plugin) { $this->plugin = $plugin; }

    public function register()
    {
        Compat::hook('PluginRegistry::categoryLoaded::blocks', function ($hook, $args) {
            require_once(__DIR__ . '/WidgetBlock.php');
            foreach (self::LIST as $id => $label) $args[0][self::PREFIX . $id] = new WidgetBlock($id, $label, $this, $this->plugin->getPluginPath());
            return false;
        });
        foreach (['Publication::publish', 'Publication::unpublish', 'IssueGridHandler::publishIssue', 'IssueGridHandler::unpublishIssue'] as $h) Compat::hook($h, function () {
            $c = Compat::request()->getContext();
            if ($c) $this->clearCache((int) $c->getId());
            return false;
        });
    }

    public static function used($context) { return $context && strpos(implode(',', array_filter((array) $context->getData('sidebar'), 'is_string')), self::PREFIX) !== false; }

    public function clearCache($cid) { foreach (self::CACHED as $k) if ($this->plugin->getSetting($cid, 'cache_' . $k)) $this->plugin->updateSetting($cid, 'cache_' . $k, '', 'string'); }

    public function html($id)
    {
        try {
            $c = Compat::request()->getContext();
            if (!$c || !isset(self::LIST[$id])) return '';
            require_once(__DIR__ . '/ScopusMatch.php'); require_once(__DIR__ . '/Render.php');
            return Render::$id($this->{'data' . ucfirst($id)}($c, (int) $c->getId()));
        } catch (\Throwable $e) { error_log('Meridian Theme widget ' . $id . ': ' . $e->getMessage()); return ''; }
    }

    /* ---------- data ---------- */

    private function s($n) { return $this->plugin->mdSettings()->get($n); }
    private function url($page, $op = null, $path = null, $params = null) { return Compat::pageUrl(Compat::request(), $page, $op, $path === null ? null : (array) $path, $params); }

    private function issues($cid, $max)
    {
        $out = [];
        foreach (Compat::select('SELECT issue_id AS id, volume, number, year, date_published, url_path, show_volume, show_number, show_year, show_title FROM issues WHERE journal_id = ? AND published = 1 ORDER BY date_published DESC, issue_id DESC LIMIT ' . (int) $max, [$cid]) as $r) {
            $l = trim(($r['show_volume'] && $r['volume'] ? 'Vol. ' . $r['volume'] : '') . ($r['show_number'] && (string) $r['number'] !== '' ? ' No. ' . $r['number'] : ''));
            $r['year'] = (int) $r['year'] ?: (int) substr((string) $r['date_published'], 0, 4);
            $r['label'] = $l; $r['path'] = (string) $r['url_path'] !== '' ? $r['url_path'] : $r['id'];
            $out[] = $r;
        }
        $need = array_filter($out, function ($r) { return $r['label'] === ''; });
        if ($need) {
            $t = $this->texts('issue_settings', 'issue_id', array_column($need, 'id'), ['title']);
            foreach ($out as $i => $r) if ($r['label'] === '') $out[$i]['label'] = $t[$r['id']]['title'] ?? (string) $r['year'];
        }
        return $out;
    }

    /** Settings of several objects in the language of the visitor, else the main language, else any. */
    public function texts($table, $key, $ids, $names)
    {
        $ids = array_values(array_unique(array_map('intval', $ids))); $out = []; $best = [];
        if (!$ids) return [];
        $now = Compat::locale(); $main = Compat::request()->getContext()->getPrimaryLocale();
        $q = function ($a) { return implode(',', array_fill(0, count($a), '?')); };
        foreach (Compat::select("SELECT $key AS id, locale, setting_name AS n, setting_value AS v FROM $table WHERE $key IN (" . $q($ids) . ') AND setting_name IN (' . $q($names) . ')', array_merge($ids, $names)) as $r) {
            if (trim((string) $r['v']) === '') continue;
            $score = $r['locale'] === $now ? 3 : ($r['locale'] === $main ? 2 : 1); $k = $r['id'] . $r['n'];
            if (($best[$k] ?? 0) < $score) { $best[$k] = $score; $out[$r['id']][$r['n']] = $r['v']; }
        }
        return $out;
    }

    private static function plain($v) { return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
    private static function day($d) { $t = strtotime((string) $d); return $t ? date('j F Y', $t) : ''; }

    private function dataIssue($c, $cid)
    {
        $i = $this->issues($cid, 1);
        if (!$i) return null;
        $o = Compat::currentIssue($cid);
        if ($o) foreach ($this->issues($cid, 1000) as $r) if ((int) $r['id'] === (int) $o->getId()) { $i = [$r]; break; }
        return ['title' => $i[0]['label'] . ($i[0]['show_year'] && $i[0]['year'] && $i[0]['label'] !== (string) $i[0]['year'] ? ' (' . $i[0]['year'] . ')' : ''), 'journal' => $c->getLocalizedData('acronym') ?: $c->getLocalizedName(),
            'cover' => $o ? $o->getLocalizedCoverImageUrl() : '', 'url' => $this->url('issue', 'view', $i[0]['path']), 'archive' => $this->url('issue', 'archive')];
    }

    private function dataActions($c, $cid)
    {
        $icons = ['instagram' => 'instagram', 'whatsapp' => 'whatsapp', 'facebook' => 'facebook', 'twitter' => 'twitter', 'x' => 'twitter', 'youtube' => 'youtube-play', 'linkedin' => 'linkedin', 'telegram' => 'telegram', 'tiktok' => 'music', 'email' => 'envelope', 'website' => 'globe'];
        $soc = [];
        foreach ($this->plugin->mdSettings()->lines('social') as $l) if ($l[0] !== '' && View::link($l[1])) $soc[] = ['name' => $l[0], 'icon' => $icons[strtolower($l[0])] ?? 'link', 'url' => View::link($l[1])];
        return ['buttons' => [
            ['icon' => 'paper-plane', 'label' => $this->s('submitLabel') ?: 'Submit your paper', 'url' => View::link($this->s('submitUrl')) ?: $this->url('about', 'submissions')],
            ['icon' => 'user-circle', 'label' => 'Become a reviewer', 'url' => View::link($this->s('wReviewerUrl')) ?: $this->url('user', 'register')],
        ], 'social' => $soc];
    }

    private function dataMenu($c, $cid)
    {
        $out = [];
        foreach ($this->plugin->mdSettings()->lines('wMenu') as $r) if ($r[1] !== '' && ($u = View::link($r[2]))) $out[] = ['icon' => $r[0] ?: 'angle-right', 'label' => $r[1], 'url' => $u, 'ext' => (bool) preg_match('#^https?://#i', $r[2])];
        return $out;
    }

    private function dataDiversity($c, $cid)
    {
        $rows = []; $other = 0; $max = max(2, $this->s('wDiversity'));
        $all = Compat::select('SELECT UPPER(x.setting_value) AS code, COUNT(*) AS n FROM author_settings x JOIN authors a ON a.author_id = x.author_id JOIN submissions s ON s.current_publication_id = a.publication_id
            WHERE x.setting_name = ? AND x.setting_value <> ? AND s.context_id = ? AND s.status = ? GROUP BY UPPER(x.setting_value) ORDER BY n DESC, code', ['country', '', $cid, self::PUBLISHED]);
        if (!$all) return null;
        $total = array_sum(array_column($all, 'n'));
        foreach ($all as $i => $r) {
            if ($i < $max - 1 || count($all) <= $max) $rows[] = ['code' => $r['code'], 'name' => Compat::country($r['code']), 'pct' => $r['n'] / $total * 100];
            else $other += $r['n'];
        }
        if ($other) $rows[] = ['code' => '', 'name' => 'Other', 'pct' => $other / $total * 100];
        return ['rows' => $rows, 'countries' => count($all), 'more' => View::link($this->s('wDiversityMore'))];
    }

    private function dataNews($c, $cid)
    {
        if (!$c->getData('enableAnnouncements')) return null;
        $rows = Compat::select('SELECT announcement_id AS id, date_posted FROM announcements WHERE assoc_type = ? AND assoc_id = ? AND (date_expire IS NULL OR date_expire >= ?) AND date_posted <= ? ORDER BY date_posted DESC, announcement_id DESC LIMIT ' . (int) $this->s('wNews'), [self::AT_JOURNAL, $cid, date('Y-m-d'), Compat::now()]);
        $t = $this->texts('announcement_settings', 'announcement_id', array_column($rows, 'id'), ['title', 'descriptionShort']); $items = [];
        foreach ($rows as $r) {
            $x = self::plain($t[$r['id']]['descriptionShort'] ?? '');
            if (mb_strlen($x) > 150) $x = rtrim(mb_substr($x, 0, 147)) . '…';
            $items[] = ['title' => self::plain($t[$r['id']]['title'] ?? ''), 'date' => self::day($r['date_posted']), 'text' => $x, 'url' => $this->url('announcement', 'view', $r['id'])];
        }
        return ['items' => $items, 'all' => $this->url('announcement')];
    }

    private function dataKeywords($c, $cid)
    {
        $rows = $this->cached($cid, 'keywords', function () use ($cid) {
            $out = Compat::select("SELECT LOWER(TRIM(x.setting_value)) AS kw, COUNT(DISTINCT v.assoc_id) AS n FROM controlled_vocab_entry_settings x JOIN controlled_vocab_entries e ON e.controlled_vocab_entry_id = x.controlled_vocab_entry_id
                JOIN controlled_vocabs v ON v.controlled_vocab_id = e.controlled_vocab_id JOIN submissions s ON s.current_publication_id = v.assoc_id
                WHERE v.symbolic = ? AND v.assoc_type = ? AND x.setting_name IN ('submissionKeyword', 'name') AND TRIM(x.setting_value) <> '' AND s.context_id = ? AND s.status = ?
                GROUP BY LOWER(TRIM(x.setting_value)) ORDER BY n DESC, kw LIMIT " . max(5, $this->s('wKeywords')), ['submissionKeyword', self::AT_PUBLICATION, $cid, self::PUBLISHED]);
            usort($out, function ($a, $b) { return strcmp($a['kw'], $b['kw']); });
            return $out;
        });
        foreach ($rows as $i => $r) $rows[$i]['url'] = $this->url('search', null, null, ['query' => $r['kw']]);
        return $rows;
    }

    /** Most used keywords, most used first. */
    public function topics($c, $n)
    {
        $r = $this->dataKeywords($c, (int) $c->getId());
        usort($r, function ($a, $b) { return $b['n'] - $a['n'] ?: strcmp($a['kw'], $b['kw']); });
        return array_slice($r, 0, $n);
    }

    /** Numbers of the most read articles. */
    public function top($cid)
    {
        return array_map('intval', array_column($this->cached($cid, 'top', function () use ($cid) {
            $m = Compat::modern();
            return Compat::select('SELECT m.submission_id AS id, SUM(m.metric) AS n FROM ' . ($m ? 'metrics_submission' : 'metrics') . ' m JOIN submissions s ON s.submission_id = m.submission_id WHERE m.context_id = ? AND m.assoc_type = ? AND s.status = ?' . ($m ? '' : " AND m.metric_type = 'ojs::counter'") . ' GROUP BY m.submission_id ORDER BY n DESC LIMIT 40', [$cid, self::AT_SUBMISSION, self::PUBLISHED]);
        }), 'id'));
    }

    private function dataPopular($c, $cid)
    {
        $ids = $this->cached($cid, 'popular', function () use ($cid) {
            $year = $this->s('wPopularPeriod') === '12'; $limit = ' GROUP BY m.submission_id ORDER BY n DESC LIMIT ' . (int) $this->s('wPopular'); $a = [$cid, self::AT_SUBMISSION, self::PUBLISHED];
            $sql = 'SELECT m.submission_id AS id, SUM(m.metric) AS n FROM %s m JOIN submissions s ON s.submission_id = m.submission_id WHERE m.context_id = ? AND m.assoc_type = ? AND s.status = ?';
            if (Compat::modern()) return Compat::select(sprintf($sql, 'metrics_submission') . ($year ? ' AND m.date >= ?' : '') . $limit, $year ? array_merge($a, [date('Y-m-d', strtotime('-12 months'))]) : $a);
            return Compat::select(sprintf($sql, 'metrics') . " AND m.metric_type = 'ojs::counter'" . ($year ? ' AND m.month >= ?' : '') . $limit, $year ? array_merge($a, [date('Ym', strtotime('-12 months'))]) : $a);
        });
        if (!$ids) return null;
        $in = implode(',', array_map('intval', array_column($ids, 'id'))); $pub = []; $who = []; $out = [];
        foreach (Compat::select("SELECT s.submission_id AS id, p.publication_id AS pid, p.date_published, p.url_path FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.submission_id IN ($in)", []) as $r) $pub[$r['id']] = $r;
        $t = $this->texts('publication_settings', 'publication_id', array_column($pub, 'pid'), ['title', 'prefix', 'subtitle']);
        if ($pub) $au = Compat::select('SELECT author_id AS id, publication_id AS pid FROM authors WHERE publication_id IN (' . implode(',', array_map('intval', array_column($pub, 'pid'))) . ') ORDER BY seq, author_id', []); else $au = [];
        $n = $this->texts('author_settings', 'author_id', array_column($au, 'id'), ['givenName', 'familyName']);
        foreach ($au as $a) $who[$a['pid']][] = trim(($n[$a['id']]['givenName'] ?? '') . ' ' . ($n[$a['id']]['familyName'] ?? ''));
        foreach ($ids as $x) {
            if (!($p = $pub[$x['id']] ?? null)) continue;
            $a = array_values(array_filter($who[$p['pid']] ?? [])); $q = $t[$p['pid']] ?? [];
            $out[] = ['title' => self::plain(trim(($q['prefix'] ?? '') . ' ' . ($q['title'] ?? '')) . (empty($q['subtitle']) ? '' : ': ' . $q['subtitle'])), 'url' => $this->url('article', 'view', (string) $p['url_path'] !== '' ? $p['url_path'] : $x['id']),
                'views' => (int) $x['n'], 'date' => self::day($p['date_published']), 'authors' => count($a) > 2 ? $a[0] . ', ' . $a[1] . ' et al.' : implode(', ', $a)];
        }
        return $out;
    }

    private function dataEditorial($c, $cid)
    {
        $groups = [];
        foreach (array_slice(Board::rows($this->s('board')), 0, $this->s('wEditorial')) as $r) {
            $role = trim((string) ($r['role'] ?? '')); $url = '';
            foreach (['scholar', 'scopus', 'sinta', 'orcid', 'other'] as $k) if ($url === '' && !empty($r[$k])) $url = strtok((string) $r[$k], "\n");
            if (!isset($groups['r' . $role])) $groups['r' . $role] = ['role' => $role, 'people' => []];
            $groups['r' . $role]['people'][] = ['name' => $r['name'], 'aff' => (string) ($r['aff'] ?? ''), 'url' => $url];
        }
        return ['groups' => array_values($groups), 'more' => $this->plugin->mdView()->boardUrl()];
    }

    private function dataVolumes($c, $cid)
    {
        $y = [];
        foreach ($this->issues($cid, 1000) as $r) $y[$r['year']][] = $r;
        if (!$y) return null;
        krsort($y); $n = array_filter(array_keys($y)); $years = [];
        foreach (array_slice($y, 0, $this->s('wVolumes'), true) as $k => $list) {
            usort($list, function ($a, $b) { return ($b['volume'] <=> $a['volume']) ?: strnatcmp((string) $b['number'], (string) $a['number']); });
            foreach ($list as $r) $years[$k ?: 'Other'][] = ['label' => $r['label'], 'url' => $this->url('issue', 'view', $r['path'])];
        }
        return ['years' => $years, 'range' => $n ? min($n) . (min($n) === max($n) ? '' : '–' . max($n)) : '', 'archive' => $this->url('issue', 'archive')];
    }

    private function dataVisitors($c, $cid)
    {
        $d = $this->cached($cid, 'visitors', function () use ($cid) {
            $max = ' ORDER BY n DESC LIMIT ' . max(2, $this->s('wVisitors'));
            if (Compat::modern()) {
                // the monthly table is filled at the end of a month, the daily one holds the days since then
                $last = Compat::select('SELECT MAX(month) AS m FROM metrics_submission_geo_monthly WHERE context_id = ?', [$cid]);
                $m = (int) ($last[0]['m'] ?? 0); $from = $m ? date('Y-m-d', mktime(0, 0, 0, $m % 100 + 1, 1, intdiv($m, 100))) : '1970-01-01';
                $r = Compat::select("SELECT code, SUM(m) AS n FROM (SELECT country AS code, metric AS m FROM metrics_submission_geo_monthly WHERE context_id = ? AND country <> ''
                    UNION ALL SELECT country AS code, metric AS m FROM metrics_submission_geo_daily WHERE context_id = ? AND country <> '' AND date >= ?) g GROUP BY code" . $max, [$cid, $cid, $from]);
                $t = Compat::select('SELECT SUM(metric) AS n FROM metrics_submission WHERE context_id = ?', [$cid]);
            } else {
                $r = Compat::select("SELECT country_id AS code, SUM(metric) AS n FROM metrics WHERE context_id = ? AND metric_type = 'ojs::counter' AND country_id IS NOT NULL AND country_id <> '' GROUP BY country_id" . $max, [$cid]);
                $t = Compat::select("SELECT SUM(metric) AS n FROM metrics WHERE context_id = ? AND metric_type = 'ojs::counter'", [$cid]);
            }
            return ['rows' => $r, 'total' => (int) ($t[0]['n'] ?? 0)];
        });
        foreach ($d['rows'] as $i => $r) $d['rows'][$i]['name'] = Compat::country($r['code']);
        return $d + ['period' => 'All time'];
    }

    private static function years($v)
    {
        $y = [];
        foreach (preg_split('/[,;\s]+/', preg_replace('/\s*[:=]\s*/', ':', (string) $v)) as $p) if (preg_match('/^(\d{4}):(\d+)$/', $p, $m)) $y[$m[1]] = (int) $m[2];
        ksort($y);
        return $y;
    }

    private function dataScholar($c, $cid)
    {
        return ['url' => $this->s('scholarUrl'), 'sinceLabel' => $this->s('scholarSince') ?: 'Since ' . (date('Y') - 5), 'all' => $this->s('scholarAll'), 'since' => $this->s('scholarAllSince'), 'h' => $this->s('scholarH'), 'hSince' => $this->s('scholarHSince'),
            'i10' => $this->s('scholarI10'), 'i10Since' => $this->s('scholarI10Since'), 'years' => self::years($this->s('scholarYears')), 'updated' => $this->s('scholarUpdated')];
    }

    private function dataPoster($c, $cid) { return ['title' => $this->s('wPosterTitle'), 'img' => $this->s('wPosterImg'), 'url' => View::link($this->s('wPosterUrl')), 'alt' => $this->s('wPosterAlt') ?: $this->s('wPosterTitle') ?: 'Poster']; }

    private function cached($cid, $key, $fn)
    {
        if ($this->plugin->mdPreviewing()) return $fn();
        $o = json_decode((string) $this->plugin->getSetting($cid, 'cache_' . $key), true);
        if (is_array($o) && isset($o['t'], $o['v']) && time() - $o['t'] < $this->s('wCache') * 3600) return $o['v'];
        $v = $fn(); $this->plugin->updateSetting($cid, 'cache_' . $key, json_encode(['t' => time(), 'v' => $v]), 'string');
        return $v;
    }

    /* ---------- Scopus: read from PDF files in the browser of the editor ---------- */

    /** ['docs' => [total, cites, date], 'citedby' => [total, date], 'years' => [year => n], 'yearsDate' => date] */
    private function scopus($cid) { $s = json_decode((string) $this->plugin->getSetting($cid, 'scopusData'), true); return is_array($s) ? $s : []; }
    private function scopusRows($cid) { $r = base64_decode((string) $this->plugin->getSetting($cid, 'scopusArticles'), true); $l = $r ? json_decode((string) @gzuncompress($r), true) : null; return is_array($l) ? $l : []; }

    private function dataScopus($c, $cid)
    {
        $s = $this->scopus($cid); $y = $s['years'] ?? [];
        if ($y) { $y += array_fill_keys(range(min(array_keys($y)), max(array_keys($y))), 0); ksort($y); }
        $d = array_filter([$s['docs']['date'] ?? '', $s['citedby']['date'] ?? '']);
        return ['url' => $this->s('scopusUrl'), 'page' => !empty($s['docs']) ? $this->url('scopusCitations') : '', 'citeScore' => $this->s('scopusCiteScore'), 'citeYear' => $this->s('scopusCiteYear'), 'sjr' => $this->s('scopusSjr'), 'snip' => $this->s('scopusSnip'),
            'quartile' => $this->s('scopusQuartile'), 'h' => $this->s('scopusH'), 'citations' => (string) ($s['citedby']['total'] ?? $s['docs']['cites'] ?? ''), 'docs' => (string) ($s['docs']['total'] ?? ''), 'years' => $y, 'yearsAsOf' => self::day($s['yearsDate'] ?? ''), 'updated' => $d ? self::day(max($d)) : ''];
    }

    /** Parts that are not sent keep the earlier data. */
    public function saveScopus($cid, $in)
    {
        $s = $this->scopus($cid); $done = false;
        $text = function ($v, $max) { return mb_substr(is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string) $v)) : '', 0, $max, 'UTF-8'); };
        $date = function ($v) { return is_string($v) && preg_match('/^\d{4}-\d\d-\d\d$/', $v) ? $v : date('Y-m-d'); };
        $count = function ($v) { return is_numeric($v) ? max(0, (int) $v) : 0; };
        if (!empty($in['docs']['rows']) && is_array($in['docs']['rows'])) {
            $rows = []; $sum = 0;
            foreach (array_slice($in['docs']['rows'], 0, 2000) as $r) {
                if (!is_array($r)) continue;
                $x = [$text($r['title'] ?? '', 600), $text($r['authors'] ?? '', 400), $text($r['source'] ?? '', 300), $count($r['year'] ?? 0), $count($r['cites'] ?? 0)];
                if ($x[0] . $x[1] !== '') { $rows[] = $x; $sum += $x[4]; }
            }
            $z = $rows ? base64_encode(gzcompress(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 9)) : '';
            if ($z === '' || strlen($z) > 65000) return false;
            $this->plugin->updateSetting($cid, 'scopusArticles', $z, 'string');
            $s['docs'] = ['total' => max(count($rows), $count($in['docs']['total'] ?? 0)), 'cites' => $sum, 'date' => $date($in['docs']['date'] ?? '')]; $done = true;
        }
        if (!empty($in['citedby']['total']) && $count($in['citedby']['total'])) {
            $s['citedby'] = ['total' => $count($in['citedby']['total']), 'date' => $date($in['citedby']['date'] ?? '')]; $y = [];
            foreach ((array) ($in['citedby']['years'] ?? []) as $k => $n) if (preg_match('/^(19|20)\d\d$/', (string) $k)) $y[(int) $k] = $count($n);
            if ($y) { ksort($y); $s['years'] = $y; $s['yearsDate'] = $s['citedby']['date']; }
            $done = true;
        }
        if ($done) $this->plugin->updateSetting($cid, 'scopusData', json_encode($s), 'string');
        return $done;
    }

    public function clearScopus($cid) { foreach (['scopusData', 'scopusArticles'] as $k) $this->plugin->updateSetting($cid, $k, '', 'string'); }

    public function scopusStatus($cid)
    {
        $s = $this->scopus($cid); $o = [];
        if (!empty($s['docs'])) $o[] = $s['docs']['total'] . ' articles (PDF of ' . $s['docs']['date'] . ')';
        if (!empty($s['citedby'])) $o[] = $s['citedby']['total'] . ' citing documents (PDF of ' . $s['citedby']['date'] . ')';
        if (!empty($s['years'])) $o[] = 'chart per year (PDF of ' . $s['yearsDate'] . ')';
        return $o ? 'In use: ' . implode(', ', $o) . '.' : 'No PDF has been read yet.';
    }

    /** Content of the page /scopusCitations, or null while there is no article list. */
    public function scopusPage($c)
    {
        $cid = (int) $c->getId(); $rows = $this->scopusRows($cid);
        if (!$rows) return null;
        require_once(__DIR__ . '/ScopusMatch.php'); require_once(__DIR__ . '/Render.php');
        $match = new ScopusMatch($this->published($cid)); $list = []; $src = [];
        foreach ($rows as $r) {
            $a = ['title' => $r[0], 'authors' => $r[1], 'source' => $r[2], 'year' => (int) $r[3], 'cites' => (int) $r[4], 'url' => ''];
            if ($hit = $match->find($a)) { $a['url'] = $this->url('article', 'view', $hit['id']); if (ScopusMatch::isUntitled($a['title'])) $a['title'] = $hit['titles'][0]; }
            $list[] = $a;
        }
        usort($list, function ($a, $b) { return ($b['year'] <=> $a['year']) ?: ($b['cites'] <=> $a['cites']) ?: strcmp($a['title'], $b['title']); });
        foreach (['scopusDocsPdf' => 'Scopus document list (PDF)', 'scopusCitedPdf' => 'Scopus cited by (PDF)'] as $k => $l) if (preg_match('#^https?://#i', $this->s($k))) $src[] = [$l, $this->s($k)];
        return Render::scopusPage(['articles' => $list, 'sources' => $src, 'citing' => $this->scopus($cid)['citedby']['total'] ?? 0, 'journal' => $c->getLocalizedData('acronym') ?: $c->getLocalizedName()] + $this->dataScopus($c, $cid));
    }

    /** Published articles for ScopusMatch: titles in every language, authors, volume, number, year and pages. */
    private function published($cid)
    {
        $out = []; $of = []; $w = ' WHERE s.context_id = ? AND s.status = ?'; $p = [$cid, self::PUBLISHED];
        foreach (Compat::select("SELECT s.submission_id AS id, p.setting_name AS n, p.setting_value AS v FROM submissions s JOIN publication_settings p ON p.publication_id = s.current_publication_id$w AND p.setting_name IN ('title', 'pages', 'issueId')", $p) as $r) {
            $id = (int) $r['id'];
            if (!isset($out[$id])) $out[$id] = ['id' => $id, 'titles' => [], 'authors' => [], 'volume' => '', 'number' => '', 'year' => 0, 'pages' => ''];
            if ($r['n'] === 'title') { if (self::plain($r['v']) !== '') $out[$id]['titles'][] = self::plain($r['v']); }
            elseif ($r['n'] === 'pages') $out[$id]['pages'] = (string) $r['v'];
            else $of[$id] = (int) $r['v'];
        }
        foreach ($out as $id => $a) if (!$a['titles']) unset($out[$id]);
        foreach (Compat::select("SELECT s.submission_id AS id, a.author_id AS a, x.setting_value AS v FROM submissions s JOIN authors a ON a.publication_id = s.current_publication_id JOIN author_settings x ON x.author_id = a.author_id$w AND x.setting_name IN ('givenName', 'familyName') ORDER BY a.seq, a.author_id", $p) as $r) {
            $id = (int) $r['id'];
            if (isset($out[$id])) $out[$id]['authors'][$r['a']] = ($out[$id]['authors'][$r['a']] ?? '') . ' ' . $r['v'];
        }
        // OJS 3.5 keeps the issue of an article in the publications table
        if (!$of) foreach (Compat::select('SELECT s.submission_id AS id, p.issue_id AS i FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id' . $w, $p) as $r) $of[(int) $r['id']] = (int) $r['i'];
        $is = [];
        foreach (Compat::select('SELECT issue_id AS id, volume, number, year FROM issues WHERE journal_id = ?', [$cid]) as $r) $is[(int) $r['id']] = $r;
        foreach ($of as $id => $i) if (isset($out[$id], $is[$i])) $out[$id] = ['volume' => (string) $is[$i]['volume'], 'number' => trim((string) $is[$i]['number']), 'year' => (int) $is[$i]['year']] + $out[$id];
        return $out;
    }
}
