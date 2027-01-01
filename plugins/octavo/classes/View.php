<?php

/**
 * Parts of the page that OJS has no template for: the opening banner, search, logos and footer columns.
 */

namespace Octavo;

class View
{
    use Hub;

    private $plugin, $s, $tm, $home = false, $people = '', $issue = null;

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
        $x = explode('#', $u, 2); $p = explode('/', $x[0]);
        return Compat::pageUrl(Compat::request(), $p[0], $p[1] ?? null, count($p) > 2 ? array_slice($p, 2) : null) . (isset($x[1]) ? '#' . $x[1] : '');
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

    public static function mix($a, $b, $t)
    {
        $o = '#';
        foreach ([1, 3, 5] as $i) $o .= sprintf('%02x', (int) round(hexdec(substr($a, $i, 2)) * (1 - $t) + hexdec(substr($b, $i, 2)) * $t));
        return $o;
    }
    public static function full($h) { return strlen($h) === 4 ? '#' . $h[1] . $h[1] . $h[2] . $h[2] . $h[3] . $h[3] : strtolower($h); }
    /** Darkened until it can be read on white. */
    private static function readable($c) { for ($i = 0; $i < 12 && self::contrast($c, '#ffffff') < 4.6; $i++) $c = self::mix($c, '#000000', .12); return $c; }

    public function vars()
    {
        $s = $this->s; $c = []; foreach (['primary', 'accent', 'background', 'soft', 'ink'] as $k) $c[$k] = self::full($s->get($k));
        $p = $c['primary']; $a = $c['accent']; $bg = $c['background']; $ink = $c['ink']; $deep = self::mix($p, '#000000', .5);
        $foot = $s->get('footerBg') !== '' ? self::full($s->get('footerBg')) : $deep;
        $r = ['card' => [18, 14, 99], 'round' => [32, 22, 99], 'soft' => [12, 9, 9], 'straight' => [0, 0, 0]][$s->get('corners')];
        $f = Settings::FONTS[$s->get('font')]; $g = Settings::FONTS[$s->get('headFont')] ?? $f;
        $v = ['p' => $p, 'p-dark' => self::mix($p, '#000000', .28), 'p-light' => self::brighter($p), 'deep' => $deep, 'on-p' => self::on($p), 'link' => self::readable($p),
            'a' => $a, 'on-a' => self::on($a), 's' => $c['soft'], 'bg' => $bg, 'foot' => $foot, 'on-foot' => self::on($foot), 'title' => $s->get('heroTitleColor'),
            'ink' => $ink, 'mut' => self::readable(self::mix($ink, '#ffffff', .24)), 'line' => self::mix($bg, $ink, .09), 'tint' => self::mix('#ffffff', $c['soft'], .16),
            'r1' => $r[0] . 'px', 'r2' => $r[1] . 'px', 'pill' => $r[2] . 'px', 'w' => $s->get('width') . 'px', 'logo' => max(24, min(200, $s->get('logoHeight'))) . 'px', 'font' => $f[2] . ', Arial, sans-serif', 'head' => $g[2] . ', Arial, sans-serif'];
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
            $s = $this->s; $cls = 'octavo' . ($this->home ? ' oc-home' : ' oc-inner') . ($s->get('sticky') ? ' oc-sticky' : '') . ($this->home && $s->get('heroOn') && !$this->hub() ? ' oc-has-hero' : '') . ($s->get('headFont') === 'cormorant' ? ' oc-serif' : '') . ($this->hub() ? ' oc-hub oc-side-' . $s->get('homeSide') : '') . ($this->masthead($html) ? ' oc-masthead' : '');
            $html = $this->wordmark($html);
            $old = $s->get('carry') ? Carry::css($this->plugin, Compat::request()->getContext()->getId(), !$this->plugin->ocPreviewing()) : '';
            $html = Html::sizes(self::layered($html, $old === '' ? '' : '<style id="oc-carry">' . $old . '</style>'));
            $html = preg_replace('/<body class="/', '<body class="' . $cls . ' ', $html, 1);
            if ($this->hub()) $html = $this->hubParts($html);
            $html = self::put($html, '#(<div class="pkp_navigation_user_wrapper"[^>]*>)#', '', $this->submit() . '$1');
            $html = self::put($html, '#<header[^>]*pkp_structure_head[^>]*>#', null, $this->topbar());
            $html = self::put($html, '#</header>#', '</header>', ($this->home ? ($this->hub() ? $this->hubHero() : $this->hero()) : '') . $this->deco('is-top'));
            $html = self::put($html, '#<div class="pkp_structure_footer_wrapper"[^>]*>#', null, $this->home ? $this->deco('is-end') . $this->steps() . $this->why() . $this->homeBoard() . $this->partners() . $this->logos() : '');
            if ($this->people !== '') $html = self::put($html, '#</h1>#', '</h1>', $this->people);
            $html = self::put($html, '#<div class="pkp_structure_footer">#', '<div class="pkp_structure_footer">', $this->footer());
            if (($m = $s->get('footerHtml')) === 'light' || ($m === 'auto' && preg_match('#<div class="pkp_footer_content">(.*)<div class="pkp_brand_footer#s', $html, $x) && Html::designed($x[1]))) $html = str_replace('<div class="pkp_footer_content">', '<div class="pkp_footer_content oc-foot-light">', $html);
        } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); }
        return $html;
    }

    /** One bar when the name, the menu and the button fit on one line. Otherwise the menu gets its own row. */
    private function masthead($html)
    {
        $s = $this->s; $l = $s->get('headLayout');
        if ($l !== 'auto') return $l === 'masthead';
        $more = $this->hub() && $s->get('menuOn') ? 70 + 9 * mb_strlen($s->get('infoLabel') . $s->get('browseLabel')) : 0;
        $t = ''; $n = 0;
        if (preg_match('#<ul id="navigationPrimary"[^>]*>(.*?)<div class="pkp_navigation_(?:user|search)_wrapper#s', $html, $m)) {
            $h = preg_replace('#<ul\b(?:(?!<ul\b).)*?</ul>#s', '', $m[1]);
            $n = preg_match_all('#<li\b[^>]*>\s*<a\b[^>]*>(.*?)</a>#s', $h, $a); $t = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(implode('', $a[1])), ENT_QUOTES, 'UTF-8'));
        }
        $p = self::parts((string) Compat::request()->getContext()->getLocalizedName());
        $name = strpos($html, 'class="is_img"') ? 260 : 70 + max(11 * mb_strlen($p[0]), 7.4 * mb_strlen($s->get('headTag') ?: $p[1]));
        $btn = $s->get('submitLabel') === '' ? 0 : 60 + 8.5 * mb_strlen($s->get('submitLabel'));
        return $name + 8.2 * mb_strlen($t) + 21 * $n + $btn + $more + 240 > $s->get('width');
    }

    /** The style sheet of OJS goes into a cascade layer, so that styles written in a page always win (see octavo.css). */
    private static function layered($html, $more)
    {
        return preg_replace_callback('#<link\b[^>]*href="([^"]*[?&;]name=stylesheet(?:&[^"]*)?)"[^>]*>#', function ($m) use ($more) {
            return '<style>@layer ojs, octavo;@import url("' . html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') . '") layer(ojs);</style><script>window.CSSLayerBlockRule||document.write(' . json_encode($m[0], JSON_HEX_TAG) . ')</script>' . $more;
        }, $html, 1) ?? $html;
    }

    /** HTML that the journal wrote itself: closed properly, and marked so that the theme only gives it starting values. */
    private function ownHtml($tm, $tpl)
    {
        foreach (['additionalHomeContent', 'pageFooter'] as $k) { $v = $tm->getTemplateVars($k); if (is_string($v) && $v !== '') { Carry::note($v); $tm->assign($k, Html::balance($v)); } }
        if (preg_match('#(navigationMenuItemViewContent|staticPages.*content)\.tpl$#i', $tpl)) { $v = $tm->getTemplateVars('content'); if (is_string($v)) { Carry::note($v); $tm->assign('content', Html::zone($v)); } }
        $keys = preg_match('#frontend/pages/(about|editorialTeam|submissions|editorialMastheadDisabled|privacy)\.tpl$#', $tpl, $m) ? ['about' => ['about'], 'editorialTeam' => ['editorialTeam'], 'submissions' => ['authorGuidelines', 'authorInformation', 'copyrightNotice'], 'editorialMastheadDisabled' => ['editorialHistory'], 'privacy' => ['privacyStatement']][$m[1]] : [];
        $c = $keys ? $tm->getTemplateVars('currentContext') : null;
        if (!$c) return;
        $new = null;
        foreach ($keys as $k) foreach ((array) $c->getData($k) as $l => $v) if (is_string($v) && is_string($l) && [Carry::note($v), $x = Html::balance($v)][1] !== $v) { $new = $new ?: clone $c; $new->setData($k, $x, $l); }
        if ($new) $tm->assign('currentContext', $new);
    }

    /* ---------- editors and reviewers ---------- */

    /** Cards on the editorial page of OJS, and on the custom pages that were chosen in the dashboard. The own text of a page is kept in OJS. */
    public function people($tm, $tpl)
    {
        $this->ownHtml($tm, $tpl);
        if ($this->hub() && preg_match('#frontend/pages/indexJournal\.tpl$#', $tpl)) {
            $this->issue = $tm->getTemplateVars('issue');
            if (!$this->s->get('issueOn')) $tm->assign('issue', null);
        }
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
        return '<section class="oc-board oc-board-home oc-band"><div class="oc-in"><div class="oc-board-head"><h2>' . self::e($s->get('boardTitle')) . '</h2>' . ($n && count($rows) > $n ? '<a href="' . self::e($this->boardUrl()) . '">' . self::e(__('common.viewAll') === '##common.viewAll##' ? 'View all' : __('common.viewAll')) . '</a>' : '') . '</div>'
            . Board::cards($n ? array_slice($rows, 0, $n) : $rows) . '</div></section>';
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
        if (!$s->get('heroOn')) return $search;
        $title = $s->get('heroTitle') !== '' ? $s->get('heroTitle') : $c->getLocalizedName();
        $text = $s->get('heroText');
        if ($text === '') { $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $c->getLocalizedData('description')), ENT_QUOTES, 'UTF-8'))); if (mb_strlen($text) > 220) $text = preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, 220)) . '…'; }
        $art = $s->get('heroArt') === 'links' ? $this->startCard() : ($s->get('heroArt') === 'cover' ? $this->cover() : ''); $img = $s->get('heroImage'); $orn = $s->get('ornament'); $ck = '';
        foreach ($s->lines('heroChecks') as $l) $ck .= '<li>' . self::e($l[0]) . '</li>';
        $btn = ($s->get('submitLabel') !== '' ? '<a class="oc-submit" href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('submitLabel')) . '</a>' : '')
            . ($s->get('heroBtn') !== '' ? '<a class="oc-ghost" href="' . self::e(self::link($s->get('heroBtnUrl'))) . '">' . self::e($s->get('heroBtn')) . '</a>' : '');
        return '<section class="oc-hero' . ($art ? '' : ' is-single') . ($img ? ' has-image' : '') . '"' . ($img ? ' style="--oc-img:url(&quot;' . self::e($img) . '&quot;)"' : '') . '>'
            . ($orn === 'none' ? '' : '<div class="oc-garden" aria-hidden="true">' . ($orn === 'sprig' ? self::sprig('') : self::leaf('is-a') . self::leaf('is-b')) . self::leaf('is-c') . ($orn === 'flower' ? self::flower('') : '') . '</div>')
            . '<div class="oc-in oc-hero-in"><div class="oc-hero-main">' . self::eyebrow($s->get('heroBadge')) . '<h2 class="oc-hero-title">' . (($tp = self::parts($title)) && $tp[1] !== '' ? self::e($tp[0]) . '<span>' . self::e($tp[1]) . '</span>' : self::e($title)) . '</h2>'
            . ($text !== '' ? '<p>' . nl2br(self::e($text)) . '</p>' : '') . ($btn ? '<div class="oc-acts">' . $btn . '</div>' : '') . ($ck ? '<ul class="oc-checks">' . $ck . '</ul>' : '') . '</div>' . $art . '</div></section>' . $search;
    }

    /* ---------- leaves and flower, drawn for this theme ---------- */

    private static function leaf($cls)
    {
        $v = '';
        foreach ([[206, 168], [176, 134], [146, 102], [116, 74], [88, 50]] as $y) foreach ([-1, 1] as $d) $v .= 'M100 ' . $y[0] . 'Q' . (100 + $d * 34) . ' ' . ($y[0] - 12) . ' ' . (100 + $d * ($y[0] > 190 || $y[0] < 100 ? 48 : 62)) . ' ' . $y[1];
        return '<svg class="oc-leaf ' . $cls . '" viewBox="0 0 200 270" aria-hidden="true" focusable="false"><path class="is-blade" d="M100 246C38 214 10 158 24 104 34 64 66 32 100 10c34 22 66 54 76 94 14 54-14 110-76 142Z"/><path class="is-vein" d="M100 268V34' . $v . '"/></svg>';
    }

    /** The mark of this theme. A sheet folded into an octavo has eight leaves, and so has this sprig. */
    private static function sprig($cls)
    {
        $l = ''; $at = [[150, 372, -158, 1.02], [152, 350, -18, 1.06], [146, 282, -150, 1.12], [147, 256, -30, 1.1], [148, 196, -142, .98], [151, 168, -40, .94], [156, 112, -128, .76], [161, 84, -62, .8]];
        foreach ($at as $n => $a) $l .= '<g class="' . ($n === 4 || $n === 7 ? 'is-gold' : ($n % 3 === 1 ? 'is-light' : 'is-plain')) . '" transform="translate(' . $a[0] . ' ' . $a[1] . ') rotate(' . $a[2] . ') scale(' . $a[3] . ')"><path class="is-blade" d="M0 0C22-34 74-46 134-12 92 24 34 30 0 0Z"/><path class="is-vein" d="M0 0C38-6 84-14 118-12M30-4l22-20M30-4l22 15M62-9l22-16M62-9l20 13"/></g>';
        return '<svg class="oc-sprig ' . $cls . '" viewBox="0 0 310 430" aria-hidden="true" focusable="false"><path class="is-stem" d="M152 430C156 340 138 270 146 210 150 160 160 120 160 78"/>' . $l . '</svg>';
    }

    /** "ABC: Journal of Everything" has a short name and a full name. */
    private static function parts($t) { return preg_match('/^(.{2,18}?)\s*[:\x{2013}\x{2014}|]\s+(.{4,})$/u', $t, $m) ? [$m[1], $m[2]] : [$t, '']; }

    /** The journal name in the header: a mark, the short name and a line below it. */
    private function wordmark($html)
    {
        $s = $this->s; $c = Compat::request()->getContext(); $p = self::parts((string) $c->getLocalizedName());
        $sub = $s->get('headTag') !== '' ? $s->get('headTag') : $p[1];
        $name = '<span class="oc-name"><b>' . self::e($p[0]) . '</b>' . ($sub !== '' ? '<small>' . self::e($sub) . '</small>' : '') . '</span>';
        $mark = $s->get('headMark') ? '<span class="oc-mark" aria-hidden="true">' . self::e(mb_strtoupper(mb_substr(preg_replace('/^(the|journal of|jurnal)\s+/iu', '', $p[0]), 0, 1))) . '</span>' : '';
        return preg_replace_callback('#(<a\b[^>]*class="(is_text|is_img)"[^>]*>)(.*?)</a>#s', function ($m) use ($s, $name, $mark) {
            if ($m[2] === 'is_text') return $m[1] . $mark . $name . '</a>';
            return $m[1] . $m[3] . ($s->get('headName') ? $name : '') . '</a>';
        }, $html, 1) ?? $html;
    }

    private static function flower($cls)
    {
        $p = '';
        foreach ([[10, 88, 'is-back'], [0, 92, 'is-front']] as $l) for ($i = 0; $i < 18; $i++) $p .= '<path class="' . $l[2] . '" transform="rotate(' . ($i * 20 + $l[0]) . ' 100 100)" d="M100 74C86 56 88 ' . (100 - $l[1] + 18) . ' 100 ' . (100 - $l[1]) . 'c12 ' . '18 14 48 0 ' . ($l[1] - 26) . 'Z"/>';
        $d = '';
        for ($i = 1; $i < 46; $i++) { $q = sqrt($i) * 4.3; $t = $i * 2.39996; $d .= '<circle cx="' . round(100 + $q * cos($t), 1) . '" cy="' . round(100 + $q * sin($t), 1) . '" r="1.5"/>'; }
        return '<svg class="oc-flower ' . $cls . '" viewBox="0 0 200 200" aria-hidden="true" focusable="false">' . $p . '<circle class="is-heart" cx="100" cy="100" r="33"/><g class="is-seed">' . $d . '</g></svg>';
    }

    private function deco($cls)
    {
        if ($this->hub() || $this->s->get('ornament') === 'none') return '';
        return '<div class="oc-deco ' . $cls . '" aria-hidden="true">' . self::leaf('is-a') . '</div>';
    }

    private function topbar()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $r = '';
        if (!$s->get('topOn')) return '';
        $l = $s->get('topText') !== '' ? $s->get('topText') : (string) $c->getData('publisherInstitution');
        if ($s->get('showIssn')) foreach (['onlineIssn' => 'e-ISSN', 'printIssn' => 'p-ISSN'] as $k => $t) if ($c->getData($k)) $r .= '<span>' . $t . ' ' . self::e($c->getData($k)) . '</span>';
        if ($s->get('topContact') !== '') $r .= '<span>' . self::mails($s->get('topContact')) . '</span>';
        return $l . $r === '' ? '' : '<div class="oc-top"><div class="oc-in"><span>' . self::e($l) . '</span><div>' . $r . '</div></div></div>';
    }

    /** Text with its email addresses as links. */
    private static function mails($t) { return preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', '<a href="mailto:$0">$0</a>', nl2br(self::e($t))); }
    private static function icon($n) { return preg_match('/^fa-[a-z0-9-]+$/', $n) ? '<i class="fa ' . $n . '" aria-hidden="true"></i>' : ''; }
    private static function eyebrow($t) { return $t === '' ? '' : '<p class="oc-eyebrow">' . self::e($t) . '</p>'; }

    /** The white card with links in the banner. */
    private function startCard()
    {
        $s = $this->s; $h = '';
        foreach ($s->lines('heroLinks') as $l) {
            $l = array_pad($l, 4, ''); if ($l[1] === '') continue;
            $u = rtrim($l[3], '/') === 'about/editorialTeam' ? $this->boardUrl() : self::link($l[3]);
            $h .= '<li><a href="' . self::e($u) . '"><span class="oc-tile">' . self::icon($l[0]) . '</span><span><strong>' . self::e($l[1]) . '</strong>' . ($l[2] !== '' ? '<small>' . self::e($l[2]) . '</small>' : '') . '</span></a></li>';
        }
        if ($h === '') return '';
        return '<div class="oc-start">' . ($s->get('heroCardTitle') !== '' ? '<h2>' . self::e($s->get('heroCardTitle')) . '</h2>' : '') . ($s->get('heroCardText') !== '' ? '<p>' . self::e($s->get('heroCardText')) . '</p>' : '') . '<ul>' . $h . '</ul></div>';
    }

    /** From submission to publication, in two to four steps. */
    private function steps()
    {
        $s = $this->s; $h = ''; $l = array_slice($s->lines('heroSteps'), 0, 4);
        if (!$s->get('stepsOn') || count($l) < 2) return '';
        foreach ($l as $x) $h .= '<li><h3>' . self::e($x[0]) . '</h3>' . ($x[1] !== '' ? '<p>' . self::e($x[1]) . '</p>' : '') . '</li>';
        return '<section class="oc-band oc-steps"><div class="oc-in"><div class="oc-sec-head">' . self::eyebrow($s->get('stepsEyebrow')) . ($s->get('stepsTitle') !== '' ? '<h2>' . self::e($s->get('stepsTitle')) . '</h2>' : '') . '</div><ol class="is-' . count($l) . '">' . $h . '</ol></div></section>';
    }

    /** The dark section: reasons and numbers. */
    private function why()
    {
        $s = $this->s; $h = ''; $n = '';
        foreach ($s->lines('whyItems') as $x) if ($x[1] !== '') $h .= '<li>' . (self::icon($x[0]) ? '<span class="oc-tile">' . self::icon($x[0]) . '</span>' : '') . '<h3>' . self::e($x[1]) . '</h3>' . ($x[2] !== '' ? '<p>' . self::e($x[2]) . '</p>' : '') . '</li>';
        foreach ($s->lines('whyStats') as $x) if ($x[0] !== '') $n .= '<li><strong>' . self::e($x[0]) . '</strong><span>' . self::e($x[1]) . '</span></li>';
        if ($h . $n === '') return '';
        return '<section class="oc-band oc-why">' . (!$this->hub() && $s->get('ornament') !== 'none' ? self::leaf('is-a') : '') . '<div class="oc-in"><div class="oc-sec-head">' . self::eyebrow($s->get('whyEyebrow')) . ($s->get('whyTitle') !== '' ? '<h2>' . self::e($s->get('whyTitle')) . '</h2>' : '') . ($s->get('whyText') !== '' ? '<p>' . nl2br(self::e($s->get('whyText'))) . '</p>' : '') . '</div>'
            . ($h ? '<ul class="oc-why-items">' . $h . '</ul>' : '') . ($n ? '<ul class="oc-why-stats">' . $n . '</ul>' : '') . '</div></section>';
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
        return '<div class="oc-find"><form class="oc-search oc-in" role="search" method="get" action="' . self::e(strtok(Compat::pageUrl(Compat::request(), 'search'), '?')) . '">'
            . $f('query', __('common.search'), '<input id="oc-query" name="query" type="search" placeholder="' . self::e($this->s->get('searchHint')) . '">')
            . $f('authors', __('search.author'), '<input id="oc-authors" name="authors" type="text">')
            . ($b ? $f('year', __('common.year') === '##common.year##' ? 'Year' : __('common.year'), '<select id="oc-year">' . $opt . '</select>') : '')
            . '<button type="submit">' . self::e(__('common.search')) . '</button></form></div>';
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
            $b = (string) $p->getContents($smarty, $r);
            if (strpos($b, 'block_custom') !== false) Carry::note($b);
            $out .= Html::balance($b);
        }
        return $out;
    }

    private function logos($from = 'logos', $title = 'logosTitle')
    {
        $h = '';
        foreach ($this->s->lines($from) as $l) {
            $u = self::link($l[2]); $img = preg_match('#^(https?:)?/#i', $l[1]) ? '<img src="' . self::e($l[1]) . '" alt="' . self::e($l[0]) . '" loading="lazy">' : self::e($l[0]);
            if ($img !== '') $h .= '<li>' . ($u ? '<a href="' . self::e($u) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img) . '</li>';
        }
        return $h === '' ? '' : '<section class="oc-band oc-logos is-' . $from . '"><div class="oc-in">' . ($this->s->get($title) !== '' ? '<h2>' . self::e($this->s->get($title)) . '</h2>' : '') . '<ul>' . $h . '</ul></div></section>';
    }

    private function footer()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $h = '';
        $about = $s->get('footerAbout'); $contact = $s->get('footerContact'); $links = ''; $soc = '';
        foreach ($s->lines('footerLinks') as $l) if ($l[0] !== '') $links .= '<li><a href="' . self::e(self::link($l[1])) . '">' . self::e($l[0]) . '</a></li>';
        foreach ($s->lines('social') as $l) if ($l[0] !== '' && self::link($l[1])) $soc .= '<li><a href="' . self::e(self::link($l[1])) . '" target="_blank" rel="noopener">' . self::e($l[0]) . '</a></li>';
        if ($this->hub()) return $this->hubFoot($about, $contact, $links, $soc);
        if ($about . $contact . $links . $soc === '') return '';
        $h .= '<div><strong class="oc-foot-name">' . self::e($c->getLocalizedName()) . '</strong>' . ($about !== '' ? '<p>' . nl2br(self::e($about)) . '</p>' : '') . ($soc ? '<ul class="oc-social">' . $soc . '</ul>' : '') . '</div>';
        if ($links) $h .= '<div><ul>' . $links . '</ul></div>';
        if ($contact !== '') $h .= '<div><h2>' . self::e(__('about.contact')) . '</h2><p>' . self::mails($contact) . '</p></div>';
        return '<div class="oc-foot">' . $h . '</div>';
    }
}
