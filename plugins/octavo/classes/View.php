<?php

/**
 * Parts of the page that OJS has no template for: the opening banner, search, logos and footer columns.
 */

namespace Octavo;

class View
{
    private $plugin, $s, $tm, $home = false, $people = '';

    public function __construct($plugin) { $this->plugin = $plugin; $this->s = $plugin->ocSettings(); }

    public static function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
    /** Only web, mail and phone addresses, or a path in this journal. */
    public static function link($u)
    {
        $u = trim((string) $u);
        if ($u === '' || $u[0] === '#') return $u;
        if (preg_match('#^(https?:|mailto:|tel:)#i', $u)) return $u;
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $u) || strpos($u, '//') === 0) return '';
        if ($u[0] === '/') return $u;
        $p = explode('/', $u);
        return Compat::pageUrl(Compat::request(), $p[0], $p[1] ?? null, count($p) > 2 ? array_slice($p, 2) : null);
    }

    /* ---------- colours ---------- */

    public static function lum($hex)
    {
        $h = ltrim($hex, '#'); if (strlen($h) === 3) $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        $v = 0;
        foreach ([.2126, .7152, .0722] as $i => $w) { $c = hexdec(substr($h, $i * 2, 2)) / 255; $v += $w * ($c <= .03928 ? $c / 12.92 : pow(($c + .055) / 1.055, 2.4)); }
        return $v;
    }
    public static function contrast($a, $b) { $x = self::lum($a); $y = self::lum($b); return (max($x, $y) + .05) / (min($x, $y) + .05); }
    private static function on($bg) { return self::contrast($bg, '#15120a') >= self::contrast($bg, '#ffffff') ? '#15120a' : '#ffffff'; }
    /** The same colour, brighter. */
    private static function brighter($c)
    {
        $o = '#';
        foreach ([1, 3, 5] as $i) $o .= sprintf('%02x', min(255, (int) round(hexdec(substr($c, $i, 2)) * 1.6 + 6)));
        return $o;
    }

    private static function mix($a, $b, $t)
    {
        $o = '#';
        foreach ([1, 3, 5] as $i) $o .= sprintf('%02x', (int) round(hexdec(substr($a, $i, 2)) * (1 - $t) + hexdec(substr($b, $i, 2)) * $t));
        return $o;
    }
    private static function full($h) { return strlen($h) === 4 ? '#' . $h[1] . $h[1] . $h[2] . $h[2] . $h[3] . $h[3] : strtolower($h); }
    /** Darkened until it can be read on white. */
    private static function readable($c) { for ($i = 0; $i < 12 && self::contrast($c, '#ffffff') < 4.6; $i++) $c = self::mix($c, '#000000', .12); return $c; }

    public function vars()
    {
        $s = $this->s; $p = self::full($s->get('primary')); $a = self::full($s->get('accent')); $bg = self::full($s->get('background'));
        $foot = $s->get('footerBg') !== '' ? self::full($s->get('footerBg')) : self::mix($p, '#000000', .3);
        $r = ['round' => [32, 22, 99], 'soft' => [16, 12, 12], 'straight' => [0, 0, 0]][$s->get('corners')] ?? [32, 22, 99];
        $f = Settings::FONTS[$s->get('font')] ?? Settings::FONTS['jakarta'];
        $v = ['p' => $p, 'p-dark' => self::mix($p, '#000000', .28), 'p-light' => self::brighter($p), 'on-p' => self::on($p), 'link' => self::readable($p),
            'a' => $a, 'on-a' => self::on($a), 'bg' => $bg, 'foot' => $foot, 'on-foot' => self::on($foot), 'title' => $s->get('heroTitleColor'),
            'r1' => $r[0] . 'px', 'r2' => $r[1] . 'px', 'pill' => $r[2] . 'px', 'w' => $s->get('width') . 'px', 'font' => $f[2] . ', Arial, sans-serif'];
        $css = '';
        foreach ($v as $k => $x) $css .= '--oc-' . $k . ':' . $x . ';';
        return ':root{' . $css . '}';
    }

    /* ---------- page ---------- */

    public function prepare($tm)
    {
        $this->tm = $tm; $r = Compat::request();
        $this->home = in_array((string) $r->getRequestedPage(), ['', 'index'], true);
        return $this;
    }

    public function filter($html)
    {
        if (!is_string($html) || strpos($html, 'pkp_head_wrapper') === false || strpos($html, '<body class="octavo ') !== false) return $html;
        try {
            $s = $this->s; $cls = 'octavo' . ($this->home ? ' oc-home' : ' oc-inner') . ($s->get('sticky') ? ' oc-sticky' : '') . ($this->home && $s->get('heroOn') ? ' oc-has-hero' : '');
            $html = preg_replace('/<body class="/', '<body class="' . $cls . ' ', $html, 1);
            $html = self::put($html, '#(<div class="pkp_navigation_user_wrapper"[^>]*>)#', '', $this->submit() . '$1');
            if ($this->home) $html = self::put($html, '#</header>#', '</header>', $this->hero());
            $html = self::put($html, '#<div class="pkp_structure_footer_wrapper"[^>]*>#', null, $this->home ? $this->homeBoard() . $this->logos() : '');
            if ($this->people !== '') $html = self::put($html, '#</h1>#', '</h1>', $this->people);
            $html = self::put($html, '#<div class="pkp_structure_footer">#', '<div class="pkp_structure_footer">', $this->footer());
        } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); }
        return $html;
    }

    /* ---------- editors and reviewers ---------- */

    /** Cards on the editorial page of OJS, and on the custom pages that were chosen in the dashboard. The own text of a page is kept in OJS. */
    public function people($tm, $tpl)
    {
        $s = $this->s; $r = Compat::request(); $c = $r->getContext();
        if (preg_match('#frontend/pages/(editorialTeam|editorialMasthead|editorialMastheadDisabled)\.tpl$#', $tpl)) {
            if (!$s->get('boardTeam') || !($rows = Board::rows($s->get('board')))) return;
            if (strpos($tpl, 'editorialMasthead.tpl')) $tm->assign('mastheadRoles', []);
            else {
                // a copy, so that nothing else on the page sees the change
                $c = clone ($tm->getTemplateVars('currentContext') ?: $c);
                $c->setData(strpos($tpl, 'Disabled') ? 'editorialHistory' : 'editorialTeam', []);
                $tm->assign('currentContext', $c);
            }
            $this->people = '<div class="oc-board">' . Board::page($rows) . '</div>';
        } elseif (preg_match('#(navigationMenuItemViewContent|staticPages.*content)\.tpl$#i', $tpl)) {
            $op = (string) $r->getRequestedOp(); $path = implode('/', array_merge([$r->getRequestedPage()], $op === '' || $op === 'index' ? [] : [$op], (array) $r->getRequestedArgs()));
            foreach (['boardPage' => 'board', 'reviewersPage' => 'reviewers'] as $k => $n) {
                if ($s->get($k) === '' || strcasecmp($s->get($k), $path) || !($rows = Board::rows($s->get($n)))) continue;
                $tm->assign('content', '<div class="oc-board">' . Board::page($rows, $n === 'reviewers') . '</div>');
                return;
            }
        }
    }

    public function boardUrl()
    {
        $p = $this->s->get('boardPage');
        return $p !== '' ? self::link($p) : Compat::pageUrl(Compat::request(), 'about', class_exists('\PKP\userGroup\relationships\enums\UserUserGroupStatus') ? 'editorialMasthead' : 'editorialTeam');
    }

    private function homeBoard()
    {
        $s = $this->s; $n = (int) $s->get('boardCount');
        if (!$s->get('boardHome') || !($rows = Board::rows($s->get('board')))) return '';
        return '<section class="oc-board oc-board-home"><div class="oc-board-head"><h2>' . self::e($s->get('boardTitle')) . '</h2>' . ($n && count($rows) > $n ? '<a href="' . self::e($this->boardUrl()) . '">' . self::e(__('common.viewAll') === '##common.viewAll##' ? 'View all' : __('common.viewAll')) . '</a>' : '') . '</div>'
            . Board::cards($n ? array_slice($rows, 0, $n) : $rows) . '</section>';
    }

    /** $keep '' = $add already holds the match, null = add before the match, text = add after it. */
    private static function put($html, $re, $keep, $add)
    {
        if ($add === '') return $html;
        return preg_replace_callback($re, function ($m) use ($keep, $add) { return $keep === '' ? str_replace('$1', $m[0], $add) : ($keep === null ? $add . $m[0] : $m[0] . $add); }, $html, 1);
    }

    private function submitUrl() { return self::link($this->s->get('submitUrl')) ?: Compat::pageUrl(Compat::request(), 'about', 'submissions'); }
    private function submit()
    {
        $l = $this->s->get('submitLabel');
        return $l === '' ? '' : '<a class="oc-submit" href="' . self::e($this->submitUrl()) . '">' . self::e($l) . '</a>';
    }

    private function hero()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $search = $s->get('searchOn') ? $this->search() : '';
        if (!$s->get('heroOn')) return $search === '' ? '' : '<div class="oc-only-search">' . $search . '</div>';
        $title = $s->get('heroTitle') !== '' ? $s->get('heroTitle') : $c->getLocalizedName();
        $text = $s->get('heroText');
        if ($text === '') { $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $c->getLocalizedData('description')), ENT_QUOTES, 'UTF-8'))); if (mb_strlen($text) > 220) $text = preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, 220)) . '…'; }
        $chips = $s->get('heroBadge') !== '' ? '<li class="is-main">' . self::e($s->get('heroBadge')) . '</li>' : '';
        if ($s->get('showIssn')) foreach (['onlineIssn' => 'e-ISSN', 'printIssn' => 'p-ISSN'] as $k => $l) if ($c->getData($k)) $chips .= '<li>' . $l . ' ' . self::e($c->getData($k)) . '</li>';
        $art = $s->get('heroArt') === 'route' ? $this->route() : ($s->get('heroArt') === 'cover' ? $this->cover() : '');
        $img = $s->get('heroImage');
        return '<section class="oc-hero' . ($search ? ' has-search' : '') . ($art ? '' : ' is-single') . ($img ? ' has-image' : '') . '"' . ($img ? ' style="--oc-img:url(&quot;' . self::e($img) . '&quot;)"' : '') . '><div class="oc-hero-in"><div class="oc-hero-main"><h2 class="oc-hero-title">' . self::e($title) . '</h2>'
            . ($text !== '' ? '<p>' . nl2br(self::e($text)) . '</p>' : '') . ($chips ? '<ul class="oc-chips">' . $chips . '</ul>' : '') . '</div>' . $art . '</div></section>' . $search;
    }

    /** The road from submission to publication, with two to four stops. */
    private function route()
    {
        $t = array_slice(array_values(array_filter(array_map('trim', explode("\n", $this->s->get('heroSteps'))), 'strlen')), 0, 4); $n = count($t);
        if ($n < 2) return '';
        $at = [2 => [[9, 84], [90, 14]], 3 => [[9, 84], [47, 50], [90, 14]], 4 => [[9, 84], [33, 62], [62, 38], [90, 14]]][$n];
        $d = 'M2 84C' . ($n === 2 ? '50 84 50 14' : ($n === 3 ? '26 84 26 50 47 50S70 14' : '20 84 20 62 33 62S48 38 62 38 76 14')) . ' 98 14';
        $h = '<div class="oc-route"><svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path class="is-road" d="' . $d . '"/><path class="is-line" d="' . $d . '"/></svg><ol>';
        foreach ($t as $i => $x) $h .= '<li class="' . ($i === $n - 1 ? 'is-last' : ($i === 0 ? 'is-first' : '')) . '" style="left:' . $at[$i][0] . '%;top:' . $at[$i][1] . '%"><span>' . self::e($x) . '</span></li>';
        return $h . '</ol></div>';
    }

    private function cover()
    {
        $i = $this->tm ? $this->tm->getTemplateVars('issue') : null;
        $u = $i && method_exists($i, 'getLocalizedCoverImageUrl') ? $i->getLocalizedCoverImageUrl() : '';
        return $u ? '<a class="oc-cover" href="' . self::e(Compat::pageUrl(Compat::request(), 'issue', 'current')) . '"><img src="' . self::e($u) . '" alt="' . self::e($i->getIssueIdentification()) . '"></a>' : '';
    }

    private function search()
    {
        $c = Compat::request()->getContext();
        $y = Compat::select('SELECT MIN(year) AS a, MAX(year) AS b FROM issues WHERE journal_id = ? AND published = 1 AND year > 0', [(int) $c->getId()]);
        $a = (int) ($y[0]['a'] ?? 0); $b = (int) ($y[0]['b'] ?? 0); $opt = '<option value="">' . self::e(__('common.all')) . '</option>';
        for ($i = $b; $a && $i >= max($a, $b - 60); $i--) $opt .= '<option value="' . $i . '">' . $i . '</option>';
        $f = function ($id, $label, $ctl) { return '<div class="oc-f is-' . $id . '"><label for="oc-' . $id . '">' . self::e($label) . '</label>' . $ctl . '</div>'; };
        return '<form class="oc-search" role="search" method="get" action="' . self::e(strtok(Compat::pageUrl(Compat::request(), 'search'), '?')) . '">'
            . $f('query', __('common.search'), '<input id="oc-query" name="query" type="search" placeholder="' . self::e($this->s->get('searchHint')) . '">')
            . $f('authors', __('search.author'), '<input id="oc-authors" name="authors" type="text">')
            . ($b ? $f('year', __('common.year') === '##common.year##' ? 'Year' : __('common.year'), '<select id="oc-year">' . $opt . '</select>') : '')
            . '<button type="submit">' . self::e(__('common.search')) . '</button></form>';
    }

    public function sidebar($smarty, $draft)
    {
        $r = Compat::request(); $c = $r->getContext(); $s = $this->s; $out = '';
        $page = (string) $r->getRequestedPage();
        if ($s->get('ctaOn') && in_array($page, ['', 'index', 'issue', 'article', 'about'], true) && $s->get('ctaTitle') . $s->get('ctaText') !== '') {
            $out .= '<div class="pkp_block oc-cta"><h2 class="title">' . self::e($s->get('ctaTitle')) . '</h2><div class="content"><p>' . nl2br(self::e($s->get('ctaText'))) . '</p><a class="oc-btn" href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('submitLabel') ?: __('about.onlineSubmissions.newSubmission')) . '</a></div></div>';
        }
        $names = $c ? (array) $c->getData('sidebar') : []; $reg = Compat::cls('PluginRegistry');
        $plugins = $names ? (array) $reg::loadCategory('blocks', true) : [];
        $edit = $draft ? (new Dashboard($this->plugin))->blockSet($c, $draft) : [];
        foreach ($names as $n) {
            if (!is_string($n) || empty($plugins[$n])) continue;
            $p = isset($edit[$n]) ? Blocks::preview($plugins[$n], $edit[$n]) : $plugins[$n];
            $out .= $p->getContents($smarty, $r);
        }
        return $out;
    }

    private function logos()
    {
        $h = '';
        foreach ($this->s->lines('logos') as $l) {
            $u = self::link($l[2]); $img = preg_match('#^(https?:)?/#i', $l[1]) ? '<img src="' . self::e($l[1]) . '" alt="' . self::e($l[0]) . '" loading="lazy">' : self::e($l[0]);
            if ($img !== '') $h .= '<li>' . ($u ? '<a href="' . self::e($u) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img) . '</li>';
        }
        return $h === '' ? '' : '<section class="oc-logos">' . ($this->s->get('logosTitle') !== '' ? '<h2>' . self::e($this->s->get('logosTitle')) . '</h2>' : '') . '<ul>' . $h . '</ul></section>';
    }

    private function footer()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $h = '';
        $about = $s->get('footerAbout'); $contact = $s->get('footerContact'); $links = ''; $soc = '';
        foreach ($s->lines('footerLinks') as $l) if ($l[0] !== '') $links .= '<li><a href="' . self::e(self::link($l[1])) . '">' . self::e($l[0]) . '</a></li>';
        foreach ($s->lines('social') as $l) if ($l[0] !== '' && self::link($l[1])) $soc .= '<li><a href="' . self::e(self::link($l[1])) . '" target="_blank" rel="noopener">' . self::e($l[0]) . '</a></li>';
        if ($about . $contact . $links . $soc === '') return '';
        $h .= '<div><strong class="oc-foot-name">' . self::e($c->getLocalizedName()) . '</strong>' . ($about !== '' ? '<p>' . nl2br(self::e($about)) . '</p>' : '') . ($soc ? '<ul class="oc-social">' . $soc . '</ul>' : '') . '</div>';
        if ($links) $h .= '<div><ul>' . $links . '</ul></div>';
        if ($contact !== '') $h .= '<div><h2>' . self::e(__('about.contact')) . '</h2><p>' . preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', '<a href="mailto:$0">$0</a>', nl2br(self::e($contact))) . '</p></div>';
        return '<div class="oc-foot">' . $h . '</div>';
    }
}
