<?php

/**
 * HTML of the sidebar widgets and the Scopus page. Receives plain data and returns escaped HTML.
 */

namespace Octavo;


class Render {

    public static function e($s) {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    public static function u($s) {
        $s = trim((string) $s);
        if ($s === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $s)) return '#';
        return self::e($s);
    }

    public static function ico($name) {
        $name = preg_replace('/[^a-z0-9-]/', '', strtolower((string) $name));
        if ($name === '') return '';
        if (strpos($name, 'fa-') !== 0) $name = 'fa-' . $name;
        return '<i class="fa ' . $name . '" aria-hidden="true"></i>';
    }

    public static function block($id, $title, $inner, $extra = '') {
        if ($inner === '' || $inner === null) return '';
        $t = $title === null
            ? '<h2 class="title ow-notitle">' . self::e(ucfirst($id)) . '</h2>'
            : '<h2 class="title">' . self::e($title) . $extra . '</h2>';
        return '<div class="pkp_block ow-block ow-' . self::e($id) . '">' . $t . '<div class="content">' . $inner . '</div></div>';
    }

    public static function issue($d) {
        if (!$d) return '';
        $img = $d['cover']
            ? '<img src="' . self::u($d['cover']) . '" alt="' . self::e('Cover: ' . $d['title']) . '" loading="lazy">'
            : '<span class="ow-cover-ph"><b>' . self::e($d['journal']) . '</b><i>' . self::e($d['title']) . '</i></span>';
        $h = '<a class="ow-cover" href="' . self::u($d['url']) . '">' . $img . '</a>'
            . '<a class="ow-issue-title" href="' . self::u($d['url']) . '">' . self::e($d['title']) . '</a>';
        if (!empty($d['archive'])) $h .= '<a class="ow-btn ow-btn-ghost" href="' . self::u($d['archive']) . '">' . self::ico('archive') . ' All Issues</a>';
        return self::block('issue', 'Journal Issue', $h);
    }

    public static function actions($d) {
        $h = '';
        foreach ($d['buttons'] as $i => $b) {
            if (!$b['url']) continue;
            $h .= '<a class="ow-btn' . ($i === 0 ? ' ow-btn-solid' : '') . '" href="' . self::u($b['url']) . '">' . self::ico($b['icon']) . ' ' . self::e($b['label']) . '</a>';
        }
        if ($d['social']) {
            $h .= '<div class="ow-social">';
            foreach ($d['social'] as $s) {
                $ext = !preg_match('#^mailto:#i', $s['url']);
                $h .= '<a href="' . self::u($s['url']) . '" title="' . self::e($s['name']) . '" aria-label="' . self::e($s['name']) . '"'
                    . ($ext ? ' target="_blank" rel="noopener"' : '') . '>' . self::ico($s['icon']) . '</a>';
            }
            $h .= '</div>';
        }
        return self::block('actions', null, $h);
    }

    public static function menu($d) {
        if (!$d) return '';
        $h = '<ul class="ow-menu">';
        foreach ($d as $m) {
            $h .= '<li><a href="' . self::u($m['url']) . '"' . ($m['ext'] ? ' target="_blank" rel="noopener"' : '') . '>'
                . self::ico($m['icon']) . '<span>' . self::e($m['label']) . '</span></a></li>';
        }
        return self::block('menu', 'Journal Menu', $h . '</ul>');
    }

    public static function diversity($d) {
        if (!$d || empty($d['rows'])) return '';
        $colors = ['var(--oc-p)', 'var(--oc-a)', '#2f6fd6', '#c23b72', '#2a9d8f', '#8a8fa8'];
        $bar = '<div class="ow-dv-bar" aria-hidden="true">';
        $list = '<ul class="ow-dv-list">';
        foreach ($d['rows'] as $i => $r) {
            $c = $colors[min($i, count($colors) - 1)];
            $bar .= '<span style="width:' . round($r['pct'], 2) . '%;background:' . $c . '" title="' . self::e($r['name']) . '"></span>';
            $flag = $r['code'] ? '<img class="ow-flag" src="https://flagcdn.com/w40/' . self::e(strtolower($r['code'])) . '.png" alt="" loading="lazy">' : '';
            $list .= '<li><span class="ow-dot" style="background:' . $c . '"></span>' . $flag
                . '<span class="ow-dv-name">' . self::e($r['name']) . '</span><b>' . self::e(round($r['pct'])) . '%</b></li>';
        }
        $bar .= '</div>';
        $list .= '</ul>';
        $h = $bar . $list;
        if (!empty($d['more'])) $h .= '<a class="ow-btn ow-btn-solid" href="' . self::u($d['more']) . '">View Details ' . self::ico('bar-chart') . '</a>';
        $chip = ' <span class="ow-chip">' . (int) $d['countries'] . ' ' . ($d['countries'] == 1 ? 'country' : 'countries') . '</span>';
        return self::block('diversity', 'Author Diversity', $h, $chip);
    }

    public static function news($d) {
        if (!$d || empty($d['items'])) return '';
        $h = '';
        foreach ($d['items'] as $n) {
            $h .= '<div class="ow-news"><a class="ow-news-t" href="' . self::u($n['url']) . '">' . self::e($n['title']) . '</a>'
                . '<div class="ow-meta">' . self::ico('calendar') . ' ' . self::e($n['date']) . '</div>'
                . ($n['text'] ? '<p>' . self::e($n['text']) . '</p>' : '') . '</div>';
        }
        if (!empty($d['all'])) $h .= '<a class="ow-more" href="' . self::u($d['all']) . '">All announcements ' . self::ico('angle-right') . '</a>';
        return self::block('news', 'News', $h);
    }

    public static function keywords($d) {
        if (!$d) return '';
        $max = 1; $min = PHP_INT_MAX;
        foreach ($d as $k) { $max = max($max, $k['n']); $min = min($min, $k['n']); }
        $h = '<div class="ow-cloud">';
        foreach ($d as $k) {
            $lvl = $max === $min ? 3 : 1 + (int) round(4 * ($k['n'] - $min) / ($max - $min));
            $h .= '<a class="ow-kw ow-kw-' . $lvl . '" href="' . self::u($k['url']) . '" title="' . self::e($k['n'] . ' article(s)') . '">' . self::e($k['kw']) . '</a> ';
        }
        return self::block('keywords', 'Keywords', $h . '</div>');
    }

    public static function popular($d) {
        if (!$d) return '';
        $h = '';
        foreach ($d as $i => $a) {
            $h .= '<div class="ow-pop"><span class="ow-rank">' . ($i + 1) . '</span><div>'
                . '<a class="ow-pop-t" href="' . self::u($a['url']) . '">' . self::e($a['title']) . '</a>'
                . '<div class="ow-meta"><span>' . self::ico('line-chart') . ' ' . self::e(number_format((int) $a['views'])) . '</span>'
                . ($a['date'] ? '<span>' . self::e($a['date']) . '</span>' : '') . '</div>'
                . ($a['authors'] ? '<div class="ow-meta ow-au">' . self::ico('user') . ' ' . self::e($a['authors']) . '</div>' : '')
                . '</div></div>';
        }
        return self::block('popular', 'Most Accessed', $h);
    }

    public static function editorial($d) {
        if (!$d || empty($d['groups'])) return '';
        $h = '';
        foreach ($d['groups'] as $g) {
            if ($g['role'] !== '') $h .= '<h3 class="ow-role">' . self::e($g['role']) . '</h3>';
            foreach ($g['people'] as $p) {
                $name = $p['url'] ? '<a href="' . self::u($p['url']) . '" target="_blank" rel="noopener">' . self::e($p['name']) . '</a>' : '<b>' . self::e($p['name']) . '</b>';
                $h .= '<div class="ow-person">' . $name . ($p['aff'] ? '<span>' . self::e($p['aff']) . '</span>' : '') . '</div>';
            }
        }
        if (!empty($d['more'])) $h .= '<a class="ow-more" href="' . self::u($d['more']) . '">' . self::ico('arrow-circle-right') . ' Read more</a>';
        return self::block('editorial', 'Editorial Board', $h);
    }

    public static function volumes($d) {
        if (!$d || empty($d['years'])) return '';
        $h = '';
        if (!empty($d['range'])) $h .= '<div class="ow-range">' . self::e($d['range']) . '</div>';
        $first = true;
        foreach ($d['years'] as $y => $items) {
            $h .= '<details class="ow-year"' . ($first ? ' open' : '') . '><summary>' . self::e($y) . '<span class="ow-count">' . count($items) . '</span></summary><ul>';
            foreach ($items as $it) $h .= '<li><a href="' . self::u($it['url']) . '">' . self::ico('book') . ' ' . self::e($it['label']) . '</a></li>';
            $h .= '</ul></details>';
            $first = false;
        }
        if (!empty($d['archive'])) $h .= '<a class="ow-more" href="' . self::u($d['archive']) . '">All issues ' . self::ico('angle-right') . '</a>';
        return self::block('volumes', 'Published Volumes', $h);
    }

    public static function visitors($d) {
        if (!$d || (!$d['total'] && empty($d['rows']))) return '';
        $h = '<div class="ow-vis"><div class="ow-vis-h"><b>Visitors</b><span>' . self::e($d['period']) . '</span></div>';
        if (!empty($d['rows'])) {
            $h .= '<div class="ow-vis-grid">';
            foreach ($d['rows'] as $r) {
                $h .= '<div class="ow-vis-row"><img class="ow-flag" src="https://flagcdn.com/w40/' . self::e(strtolower($r['code'])) . '.png" alt="" loading="lazy">'
                    . '<span title="' . self::e($r['name']) . '">' . self::e(strtoupper($r['code'])) . '</span><b>' . self::e(number_format((int) $r['n'])) . '</b></div>';
            }
            $h .= '</div>';
        }
        $h .= '<div class="ow-vis-total"><span>Total views &amp; downloads</span><b>' . self::e(number_format((int) $d['total'])) . '</b></div>';
        $h .= '<div class="ow-vis-note">Source: OJS usage statistics</div></div>';
        return self::block('visitors', 'Visitors', $h);
    }

    public static function scholar($d) {
        if (!$d || ($d['all'] === '' && empty($d['years']))) return '';
        $h = '<table class="ow-gs"><thead><tr><th></th><th>All</th><th>' . self::e($d['sinceLabel']) . '</th></tr></thead><tbody>';
        foreach ([['Citations', 'all', 'since'], ['h-index', 'h', 'hSince'], ['i10-index', 'i10', 'i10Since']] as $r) {
            if ($d[$r[1]] === '' && $d[$r[2]] === '') continue;
            $h .= '<tr><td>' . $r[0] . '</td><td>' . self::e($d[$r[1]]) . '</td><td>' . self::e($d[$r[2]]) . '</td></tr>';
        }
        $h .= '</tbody></table>';
        if (!empty($d['years'])) {
            $max = max(1, max(array_values($d['years'])));
            $h .= '<div class="ow-gs-chart" role="img" aria-label="Citations per year">';
            foreach ($d['years'] as $y => $n) {
                $h .= '<div class="ow-gs-col" title="' . self::e($y . ': ' . $n) . '"><i style="height:' . max(3, round($n / $max * 100)) . '%"></i><span>' . self::e(substr($y, -2)) . '</span></div>';
            }
            $h .= '</div>';
        }
        $foot = '';
        if ($d['updated'] !== '') $foot .= '<span>Updated ' . self::e($d['updated']) . '</span>';
        if ($d['url'] !== '') $foot .= '<a href="' . self::u($d['url']) . '" target="_blank" rel="noopener">' . self::ico('google') . ' Scholar profile</a>';
        if ($foot) $h .= '<div class="ow-gs-foot">' . $foot . '</div>';
        return self::block('scholar', 'Google Scholar Citation', $h);
    }

    public static function scopus($d) {
        if (!$d || ($d['citeScore'] === '' && $d['citations'] === '' && empty($d['years']))) return '';
        $h = '';
        if ($d['citeScore'] !== '') {
            $h .= '<div class="ow-sc-hero"><div class="ow-sc-score"><b>' . self::e($d['citeScore']) . '</b><span>CiteScore'
                . ($d['citeYear'] !== '' ? ' ' . self::e($d['citeYear']) : '') . '</span></div>';
            if ($d['quartile'] !== '') $h .= '<span class="ow-sc-q">' . self::e($d['quartile']) . '</span>';
            $h .= '</div>';
        }
        $cells = [['Citations', $d['citations']], ['Documents', $d['docs']], ['h-index', $d['h']], ['SJR', $d['sjr']], ['SNIP', $d['snip']]];
        $tiles = '';
        foreach ($cells as $c) if ($c[1] !== '') $tiles .= '<div><b>' . self::e($c[1]) . '</b><span>' . $c[0] . '</span></div>';
        if ($tiles) $h .= '<div class="ow-sc-tiles">' . $tiles . '</div>';
        if (!empty($d['years'])) {
            $max = max(1, max(array_values($d['years'])));
            $h .= '<div class="ow-gs-chart ow-sc-chart" role="img" aria-label="Scopus citations per year">';
            foreach ($d['years'] as $y => $n) {
                $h .= '<div class="ow-gs-col" title="' . self::e($y . ': ' . $n) . '"><i style="height:' . ($n ? max(3, round($n / $max * 100)) : 0) . '%"></i><span>' . self::e(substr($y, -2)) . '</span></div>';
            }
            $h .= '</div>';
        }
        $foot = '';
        if ($d['updated'] !== '') $foot .= '<span>Updated ' . self::e($d['updated']) . '</span>';
        if (!empty($d['page'])) $foot .= '<a href="' . self::u($d['page']) . '">' . self::ico('bar-chart') . ' Scopus source</a>';
        elseif ($d['url'] !== '') $foot .= '<a href="' . self::u($d['url']) . '" target="_blank" rel="noopener">' . self::ico('external-link') . ' Scopus source</a>';
        if ($foot) $h .= '<div class="ow-gs-foot">' . $foot . '</div>';
        return self::block('scopus', 'Scopus Citation', $h);
    }

    public static function scopusPage($d) {
        $list = $d['articles'];
        $n = count($list);
        $sum = array_sum(array_column($list, 'cites'));
        $byYear = [];
        foreach ($list as $a) {
            if (!$a['year']) continue;
            if (!isset($byYear[$a['year']])) $byYear[$a['year']] = [0, 0];
            $byYear[$a['year']][0] += $a['cites'];
            $byYear[$a['year']][1]++;
        }
        $noYear = $n - array_sum(array_column($byYear, 1));
        $first = $byYear ? min(array_keys($byYear)) : 0;
        $last = $byYear ? max(array_keys($byYear)) : 0;
        if ($byYear) $byYear += array_fill_keys(range($first, $last), [0, 0]);
        ksort($byYear);
        $pct = function ($x, $of) { return $of ? round($x / $of * 100) . '%' : '0%'; };

        $h = '<div class="ow-page ow-sp"><p class="ow-sp-kicker">Scopus Secondary Documents</p>'
            . '<p class="ow-sp-intro">' . self::e($d['journal']) . ' articles recorded in Scopus as secondary documents, which means they are cited by publications indexed in Scopus.</p>';

        $cards = [
            ['file-text-o', $n, $n === 1 ? 'Article cited' : 'Articles cited'],
            ['quote-right', $sum, 'Total citations'],
            ['bar-chart', $n ? number_format($sum / $n, 1) : '0', 'Citations per article'],
            ['files-o', $d['citing'] ?: '', 'Citing documents'],
            ['calendar', $first ? ($first === $last ? $first : $first . '–' . $last) : '', 'Publication years'],
            ['star-o', $d['citeScore'], 'CiteScore' . ($d['citeYear'] !== '' ? ' ' . $d['citeYear'] : '')],
            ['trophy', $d['quartile'], 'Quartile'], ['line-chart', $d['h'], 'h-index'], ['line-chart', $d['sjr'], 'SJR'], ['line-chart', $d['snip'], 'SNIP'],
        ];
        $h .= '<div class="ow-sp-cards">';
        foreach ($cards as $c) {
            if ((string) $c[1] === '') continue;
            $h .= '<div class="ow-sp-card"><span class="ow-sp-ico">' . self::ico($c[0]) . '</span><span><b>' . self::e($c[1]) . '</b><small>' . self::e($c[2]) . '</small></span></div>';
        }
        $h .= '</div>';

        $top = null;
        foreach ($list as $a) if ($a['title'] !== '' && (!$top || $a['cites'] > $top['cites'])) $top = $a;
        if ($top && $sum) {
            $h .= '<div class="ow-sp-facts"><div class="ow-sp-fact is-top"><small>Most cited article</small><b>' . self::plural($top['cites'], 'citation') . '</b><p>' . self::articleTitle($top) . ($top['year'] ? ' (' . (int) $top['year'] . ')' : '') . '</p></div>';
            $peak = self::peak(array_map(function ($v) { return $v[0]; }, $byYear));
            if ($peak) $h .= '<div class="ow-sp-fact"><small>Peak publication year</small><b>' . $peak . '</b><p>' . self::plural($byYear[$peak][0], 'citation') . ' from ' . self::plural($byYear[$peak][1], 'article') . ', ' . $pct($byYear[$peak][0], $sum) . ' of all citations.</p></div>';
            $five = count(array_filter($list, function ($a) { return $a['cites'] >= 5; }));
            $h .= '<div class="ow-sp-fact"><small>Cited 5 times or more</small><b>' . self::plural($five, 'article') . '</b><p>' . $pct($five, $n) . ' of the articles cited in Scopus.</p></div></div>';
        }

        if (!empty($d['years'])) {
            $cols = [];
            foreach ($d['years'] as $y => $c) $cols[$y] = [$c, ''];
            $end = max(array_keys($d['years']));
            $h .= '<section><h2>Citations received each year</h2><p class="ow-sp-note">Counted by the year of the citing document.</p>' . self::columns($cols);
            if ($d['yearsAsOf'] !== '') $h .= '<p class="ow-sp-note">Data as of ' . self::e($d['yearsAsOf']) . '.' . (strpos($d['yearsAsOf'], (string) $end) !== false ? ' ' . self::e($end) . ' is still in progress.' : '') . '</p>';
            $h .= '</section>';
        }

        if ($byYear) {
            $cols = [];
            foreach ($byYear as $y => $v) $cols[$y] = [$v[0], self::plural($v[1], 'article')];
            $h .= '<section><h2>Citations by publication year</h2><p class="ow-sp-note">Counted by the year the cited article was published.</p>' . self::columns($cols);
            if ($noYear) $h .= '<p class="ow-sp-note">Not shown: ' . self::plural($noYear, 'article') . ' without a publication year in Scopus.</p>';
            $h .= '</section>';
        }

        $bands = [['No citations', 0, 0], ['1 citation', 1, 1], ['2–4 citations', 2, 4], ['5–9 citations', 5, 9], ['10 or more', 10, PHP_INT_MAX]];
        $h .= '<section><h2>How citations are distributed</h2><div class="ow-sp-bands">';
        foreach ($bands as $b) {
            $x = count(array_filter($list, function ($a) use ($b) { return $a['cites'] >= $b[1] && $a['cites'] <= $b[2]; }));
            if (!$b[2] && !$x) continue;
            $h .= '<div class="ow-sp-band"><span>' . $b[0] . '</span><span class="ow-sp-track"><i style="width:' . ($n ? round($x / $n * 100, 1) : 0) . '%"></i></span><span><b>' . self::plural($x, 'article') . '</b> (' . $pct($x, $n) . ')</span></div>';
        }
        $h .= '</div></section>';

        $h .= '<section><h2>Cited articles</h2>';
        if ($n < (int) $d['docs']) $h .= '<p class="ow-sp-note">Showing ' . $n . ' of ' . self::e($d['docs']) . ' documents.</p>';
        $h .= '<table class="ow-sp-table"><thead><tr><th scope="col">No</th><th scope="col"><button type="button">Title &amp; Authors</button></th>'
            . '<th scope="col" data-num aria-sort="descending"><button type="button">Year</button></th><th scope="col">Vol/No</th><th scope="col" data-num><button type="button">Citations</button></th></tr></thead><tbody>';
        foreach ($list as $a) {
            $vol = self::volNo($a['source']);
            $h .= '<tr><td></td><td data-v="' . self::e($a['title']) . '"><span class="ow-sp-title">' . self::articleTitle($a) . '</span><span class="ow-sp-au">' . self::e($a['authors']) . '</span>'
                . ($vol !== '' ? '<span class="ow-sp-src">' . self::e($vol) . '</span>' : '') . '</td>'
                . '<td data-v="' . (int) $a['year'] . '">' . ($a['year'] ? (int) $a['year'] : '–') . '</td><td title="' . self::e($a['source']) . '">' . self::e($vol !== '' ? $vol : '–') . '</td>'
                . '<td data-v="' . (int) $a['cites'] . '"><b class="ow-sp-cites">' . (int) $a['cites'] . '</b></td></tr>';
        }
        $h .= '</tbody></table>';
        if (!empty($d['sources'])) {
            $h .= '<p class="ow-sp-foot">Source:';
            foreach ($d['sources'] as $f) $h .= ' <a href="' . self::u($f[1]) . '" target="_blank" rel="noopener">' . self::ico('file-pdf-o') . ' ' . self::e($f[0]) . '</a>';
            $h .= '</p>';
        }
        return $h . '</section></div>';
    }

    private static function plural($n, $word) { return (int) $n . ' ' . $word . ((int) $n === 1 ? '' : 's'); }

    private static function peak($values) {
        $best = 0;
        foreach ($values as $k => $v) if ($v > 0 && (!$best || $v >= $values[$best])) $best = $k;
        return $best;
    }

    private static function articleTitle($a) {
        if (ScopusMatch::isUntitled($a['title'])) return '<em>(Title not recorded in Scopus)</em>';
        return $a['url'] !== '' ? '<a href="' . self::u($a['url']) . '">' . self::e($a['title']) . '</a>' : self::e($a['title']);
    }

    private static function volNo($source) {
        list($vol, $no) = ScopusMatch::volNo($source);
        $out = [];
        if ($vol !== '') $out[] = 'Vol. ' . $vol;
        if ($no !== '') $out[] = 'No. ' . $no;
        return implode(', ', $out);
    }

    private static function columns($cols) {
        $values = array_map(function ($c) { return $c[0]; }, $cols);
        $max = max(1, max($values));
        $peak = self::peak($values);
        $h = '<div class="ow-sp-scroll"><div class="ow-sp-chart" role="list">';
        foreach ($cols as $x => $c) {
            $h .= '<div role="listitem" class="ow-sp-col' . ($x === $peak ? ' is-peak' : '') . '" title="' . self::e($x . ': ' . self::plural($c[0], 'citation') . ($c[1] !== '' ? ', ' . $c[1] : '')) . '">'
                . '<span class="ow-sp-plot"><b>' . (int) $c[0] . '</b><i style="height:' . round($c[0] / $max * 200) . 'px"></i></span><span class="ow-sp-year">' . self::e($x) . '</span>'
                . ($c[1] !== '' ? '<span class="ow-sp-sub">' . self::e($c[1]) . '</span>' : '') . '</div>';
        }
        return $h . '</div></div>';
    }

    public static function poster($d) {
        if (!$d || $d['img'] === '') return '';
        $img = '<img src="' . self::u($d['img']) . '" alt="' . self::e($d['alt']) . '" loading="lazy">';
        $h = $d['url'] !== '' ? '<a class="ow-poster" href="' . self::u($d['url']) . '" target="_blank" rel="noopener">' . $img . '</a>' : '<div class="ow-poster">' . $img . '</div>';
        return self::block('poster', $d['title'] !== '' ? $d['title'] : 'Poster', $h);
    }
}
