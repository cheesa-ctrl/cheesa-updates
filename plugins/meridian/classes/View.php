<?php

/**
 * Parts of the page that OJS has no template for: the opening banner, search, logos and footer columns.
 */

namespace Meridian;

class View
{
    use Portal;

    private $plugin, $s, $tm, $home = false, $people = '', $issue = null;

    public function __construct($plugin) { $this->plugin = $plugin; $this->s = $plugin->mdSettings(); }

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
        $s = $this->s; $c = []; foreach (['primary', 'sea', 'accent', 'background', 'soft', 'ink'] as $k) $c[$k] = self::full($s->get($k));
        $p = $c['primary']; $a = $c['accent']; $bg = $c['background']; $ink = $c['ink']; $deep = self::lum($p) < .03 ? $p : self::mix($p, '#000000', .45);
        $foot = $s->get('footerBg') !== '' ? self::full($s->get('footerBg')) : $deep;
        $r = ['card' => [18, 12, 8], 'round' => [28, 20, 99], 'soft' => [10, 8, 6], 'straight' => [0, 0, 0]][$s->get('corners')];
        $f = Settings::FONTS[$s->get('font')]; $g = Settings::FONTS[$s->get('headFont')] ?? $f;
        $v = ['p' => $p, 'p-dark' => self::mix($p, '#000000', .28), 'p-light' => self::brighter($p), 'deep' => $deep, 'on-p' => self::on($p), 'sea' => $c['sea'], 'on-sea' => self::on($c['sea']), 'link' => self::readable(self::mix($c['sea'], '#000000', .08)), 'gold' => self::readable(self::mix($a, '#000000', .2)),
            'a' => $a, 'on-a' => self::on($a), 's' => $c['soft'], 'bg' => $bg, 'foot' => $foot, 'on-foot' => self::on($foot), 'title' => $s->get('heroTitleColor') ?: $ink,
            'ink' => $ink, 'mut' => self::readable(self::mix($ink, '#ffffff', .24)), 'line' => self::mix($bg, $ink, .09), 'tint' => self::mix('#ffffff', $c['soft'], .16),
            'r1' => $r[0] . 'px', 'r2' => $r[1] . 'px', 'pill' => $r[2] . 'px', 'w' => $s->get('width') . 'px', 'logo' => max(24, min(200, $s->get('logoHeight'))) . 'px', 'font' => $f[2] . ', Arial, sans-serif', 'head' => $g[2] . ', Arial, sans-serif', 'hw' => $s->get('headFont') === 'dmserif' ? '400' : '700'];
        $css = '';
        foreach ($v as $k => $x) $css .= '--md-' . $k . ':' . $x . ';';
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
        if (!is_string($html) || strpos($html, 'pkp_head_wrapper') === false || strpos($html, '<body class="meridian ') !== false) return $html;
        try {
            $s = $this->s; $cls = 'meridian' . ($this->home ? ' md-home' : ' md-inner') . ($s->get('sticky') ? ' md-sticky' : '') . ($this->home && $s->get('heroOn') && !$this->portal() ? ' md-has-hero' : '') . ($this->calm() ? ' md-calm' : '') . ($this->portal() ? ' md-portal' . ($this->masthead($html) ? ' md-masthead' : ' md-onerow') : ($this->masthead($html) ? ' md-masthead' : ''));
            $html = $this->wordmark($html);
            $old = $s->get('carry') ? Carry::css($this->plugin, Compat::request()->getContext()->getId(), !$this->plugin->mdPreviewing()) : '';
            $html = Html::sizes(self::layered($html, $old === '' ? '' : '<style id="md-carry">' . $old . '</style>'));
            $html = preg_replace('/<body class="/', '<body class="' . $cls . ' ', $html, 1);
            if ($this->portal()) $html = $this->portalParts($html);
            $html = self::put($html, '#(<div class="pkp_navigation_user_wrapper"[^>]*>)#', '', $this->submit() . '$1');
            $html = self::put($html, $this->portal() ? '#<div class="pkp_head_wrapper"[^>]*>#' : '#<header[^>]*pkp_structure_head[^>]*>#', $this->portal() ? '' : null, ($top = $this->topbar()) === '' ? '' : ($this->portal() ? '$1' : '') . $top);
            $html = self::put($html, '#</header>#', '</header>', ($this->home ? ($this->portal() ? $this->feat . $this->call() . $this->topics() : $this->hero()) . $this->quick() : $this->shore('is-hang', ['s', 'sea'])));
            $html = self::put($html, '#<div class="pkp_structure_footer_wrapper"[^>]*>#', null, ($this->home ? $this->promos() . $this->steps() . $this->why() . $this->faq() . $this->homeBoard() . $this->logos() . $this->closing() : '') . $this->shore('is-foot', ['s', 'sea', 'foot']));
            if ($this->people !== '') $html = self::put($html, '#</h1>#', '</h1>', $this->people);
            $html = self::put($html, '#<div class="pkp_structure_footer">#', '<div class="pkp_structure_footer">', $this->footer());
            if (($m = $s->get('footerHtml')) === 'light' || ($m === 'auto' && preg_match('#<div class="pkp_footer_content">(.*)<div class="pkp_brand_footer#s', $html, $x) && Html::designed($x[1]))) $html = str_replace('<div class="pkp_footer_content">', '<div class="pkp_footer_content md-foot-light">', $html);
        } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); }
        return $html;
    }

    /** One bar when the name, the menu and the button fit on one line. Otherwise the menu gets its own row. */
    private function masthead($html)
    {
        $s = $this->s; $l = $s->get('headLayout');
        if ($l !== 'auto') return $l === 'masthead';
        $more = $this->portal() ? ($s->get('searchOn') ? 70 : -170) + ($s->get('megaOn') ? 30 + 9 * mb_strlen($s->get('megaLabel')) : 0) : 0;
        $t = ''; $n = 0;
        if (preg_match('#<ul id="navigationPrimary"[^>]*>(.*?)<div class="pkp_navigation_(?:user|search)_wrapper#s', $html, $m)) {
            $h = preg_replace('#<ul\b(?:(?!<ul\b).)*?</ul>#s', '', $m[1]);
            $n = preg_match_all('#<li\b[^>]*>\s*<a\b[^>]*>(.*?)</a>#s', $h, $a); $t = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(implode('', $a[1])), ENT_QUOTES, 'UTF-8'));
        }
        $p = self::parts((string) Compat::request()->getContext()->getLocalizedName());
        $name = strpos($html, 'class="is_img"') ? 260 : 70 + max(11 * mb_strlen($p[0]), 7.4 * mb_strlen($s->get('headTag') ?: $p[1]));
        $btn = $this->portal() || $s->get('submitLabel') === '' ? 0 : 60 + 8.5 * mb_strlen($s->get('submitLabel'));
        return $name + 8.2 * mb_strlen($t) + 21 * $n + $btn + $more + 240 > $s->get('width');
    }

    /** The style sheet of OJS goes into a cascade layer, so that styles written in a page always win (see meridian.css). */
    private static function layered($html, $more)
    {
        return preg_replace_callback('#<link\b[^>]*href="([^"]*[?&;]name=stylesheet(?:&[^"]*)?)"[^>]*>#', function ($m) use ($more) {
            return '<style>@layer ojs, meridian;@import url("' . html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') . '") layer(ojs);</style><script>window.CSSLayerBlockRule||document.write(' . json_encode($m[0], JSON_HEX_TAG) . ')</script>' . $more;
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
        if ($this->portal() && preg_match('#frontend/pages/indexJournal\.tpl$#', $tpl)) {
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
            $this->people = '<div class="md-board">' . Board::page($rows) . '</div>';
        } elseif (preg_match('#(navigationMenuItemViewContent|staticPages.*content)\.tpl$#i', $tpl)) {
            $op = (string) $r->getRequestedOp(); $path = implode('/', array_merge([$r->getRequestedPage()], $op === '' || $op === 'index' ? [] : [$op], (array) $r->getRequestedArgs()));
            foreach (['boardPage' => 'board', 'reviewersPage' => 'reviewers'] as $k => $n) {
                if ($s->get($k) === '' || strcasecmp($s->get($k), $path) || !($rows = Board::rows($s->get($n)))) continue;
                $tm->assign('content', '<div class="md-board">' . Board::page($rows, $n === 'reviewers') . '</div>');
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
        return '<section class="md-board md-board-home md-band"><div class="md-in"><div class="md-board-head"><h2>' . self::e($s->get('boardTitle')) . '</h2>' . ($n && count($rows) > $n ? '<a href="' . self::e($this->boardUrl()) . '">' . self::e(__('common.viewAll') === '##common.viewAll##' ? 'View all' : __('common.viewAll')) . '</a>' : '') . '</div>'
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
        return $l === '' ? '' : '<a class="md-submit" href="' . self::e($this->submitUrl()) . '">' . self::e($l) . '</a>';
    }

    private function hero()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $search = $s->get('searchOn') ? $this->search() : '';
        if (!$s->get('heroOn')) return $search;
        $title = $s->get('heroTitle') !== '' ? $s->get('heroTitle') : $c->getLocalizedName();
        $text = $s->get('heroText');
        if ($text === '') { $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $c->getLocalizedData('description')), ENT_QUOTES, 'UTF-8'))); if (mb_strlen($text) > 220) $text = preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, 220)) . '…'; }
        $orn = $s->get('ornament'); $ck = ''; $photo = $s->get('heroImage');
        $art = ['links' => function () { return $this->startCard(); }, 'cover' => function () { return $this->cover(); }, 'none' => function () { return ''; },
            'photo' => function () use ($photo) { return $photo ? '<div class="md-photo"><img src="' . self::e($photo) . '" alt=""></div>' : ''; }][$s->get('heroArt')]();
        foreach ($s->lines('heroChecks') as $l) $ck .= '<li>' . self::e($l[0]) . '</li>';
        $btn = ($s->get('submitLabel') !== '' ? '<a class="md-submit" href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('submitLabel')) . '</a>' : '')
            . ($s->get('heroBtn') !== '' ? '<a class="md-ghost" href="' . self::e(self::link($s->get('heroBtnUrl'))) . '">' . self::e($s->get('heroBtn')) . '</a>' : '');
        return '<section class="md-hero is-' . self::e($s->get('heroArt')) . ($art ? '' : ' is-single') . '">'
            . ($orn === 'tide' || $orn === 'sun' ? '<div class="md-sun" aria-hidden="true"><i></i></div>' : '')
            . '<div class="md-in md-hero-in"><div class="md-hero-main">' . self::eyebrow($s->get('heroBadge')) . '<h2 class="md-hero-title">' . $this->twoTone($title) . '</h2>'
            . ($text !== '' ? '<p>' . nl2br(self::e($text)) . '</p>' : '') . ($btn ? '<div class="md-acts">' . $btn . '</div>' : '') . ($ck ? '<ul class="md-checks">' . $ck . '</ul>' : '') . '</div>' . $art . '</div>'
            . $this->shore('is-hero', ['s', 'sea']) . '</section><div class="md-sea">' . $search . $this->shore('is-deep', ['p', 'bg']) . '</div>';
    }

    /** The second half of the title gets the colour of the sea. "ABC: Journal of Everything" has the short name on its own line. */
    private function twoTone($t)
    {
        $p = self::parts($t);
        if ($p[1] !== '') return self::e($p[0]) . '<span class="is-long">' . self::e($p[1]) . '</span>';
        $w = preg_split('/\s+/u', trim($t)); $n = count($w);
        if (!$this->s->get('heroTwoTone') || $n < 2) return self::e($t);
        $k = (int) floor($n / 2);
        return self::e(implode(' ', array_slice($w, 0, $k))) . ' <span>' . self::e(implode(' ', array_slice($w, $k))) . '</span>';
    }

    /* ---------- waves, drawn for this theme ---------- */

    /** One wave as a closed shape: height of the line, height of the swell, length, shift. */
    private static function wave($y, $a, $l, $x, $fill, $end)
    {
        $d = 'M' . (-$x) . ' ' . $y . 'q' . ($l / 4) . ' ' . (-$a) . ' ' . ($l / 2) . ' 0';
        for ($i = -$x + $l / 2; $i < 1440; $i += $l / 2) $d .= 't' . ($l / 2) . ' 0';
        return '<path fill="var(--md-' . $fill . ')" d="' . $d . 'V' . $end . 'H' . (-$x) . 'Z"/>';
    }

    private function shore($cls, $fills)
    {
        if ($this->calm()) return '';
        $f = ['is-hero' => [[46, 84, 1080, 330], [74, 66, 900, 120]], 'is-deep' => [[62, 74, 480, 60], [100, 20, 2900, 0]], 'is-hang' => [[52, 60, 820, 100], [84, 52, 620, 260]], 'is-foot' => [[34, 60, 980, 200], [60, 62, 760, 40], [90, 40, 560, 300]]][$cls];
        $h = ''; foreach ($fills as $i => $c) $h .= self::wave($f[$i][0], $f[$i][1], $f[$i][2], $f[$i][3], $c, $i === count($fills) - 1 ? 121 : 114); // only the front wave reaches the edge: no hairline of another colour
        return '<div class="md-shore ' . $cls . '" aria-hidden="true"><svg viewBox="0 0 1440 120" preserveAspectRatio="none" focusable="false">' . $h . '</svg></div>';
    }

    /** "ABC: Journal of Everything" has a short name and a full name. */
    private static function parts($t) { return preg_match('/^(.{2,18}?)\s*[:\x{2013}\x{2014}|]\s+(.{4,})$/u', $t, $m) ? [$m[1], $m[2]] : [$t, '']; }

    /** The journal name in the header: a mark, the short name and a line below it. */
    private function wordmark($html)
    {
        $s = $this->s; $c = Compat::request()->getContext(); $p = self::parts((string) $c->getLocalizedName());
        $sub = $s->get('headTag') !== '' ? $s->get('headTag') : $p[1];
        $name = '<span class="md-name"><b>' . self::e($p[0]) . '</b>' . ($sub !== '' ? '<small>' . self::e($sub) . '</small>' : '') . '</span>';
        $mark = $s->get('headMark') ? '<span class="md-mark" aria-hidden="true">' . self::e(mb_strtoupper(mb_substr(preg_replace('/^(the|journal of|jurnal)\s+/iu', '', $p[0]), 0, 1))) . '</span>' : '';
        return preg_replace_callback('#(<a\b[^>]*class="(is_text|is_img)"[^>]*>)(.*?)</a>#s', function ($m) use ($s, $name, $mark) {
            if ($m[2] === 'is_text') return $m[1] . $mark . $name . '</a>';
            return $m[1] . $m[3] . ($s->get('headName') ? $name : '') . '</a>';
        }, $html, 1) ?? $html;
    }

    private function topbar()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $r = '';
        if (!$s->get('topOn')) return '';
        $l = $s->get('topText') !== '' ? $s->get('topText') : (string) $c->getData('publisherInstitution');
        if ($s->get('showIssn')) foreach (['onlineIssn' => 'e-ISSN', 'printIssn' => 'p-ISSN'] as $k => $t) if ($c->getData($k)) $r .= '<span>' . $t . ' ' . self::e($c->getData($k)) . '</span>';
        if ($s->get('topContact') !== '') $r .= '<span>' . self::mails($s->get('topContact')) . '</span>';
        return $l . $r === '' ? '' : '<div class="md-top"><div class="md-in"><span>' . self::e($l) . '</span><div>' . $r . '</div></div></div>';
    }

    /** Text with its email addresses as links. */
    private static function mails($t) { return preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', '<a href="mailto:$0">$0</a>', nl2br(self::e($t))); }
    private static function icon($n) { return preg_match('/^fa-[a-z0-9-]+$/', $n) ? '<i class="fa ' . $n . '" aria-hidden="true"></i>' : ''; }
    private static function eyebrow($t) { return $t === '' ? '' : '<p class="md-eyebrow">' . self::e($t) . '</p>'; }

    /** The white card with links in the banner. */
    private function startCard()
    {
        $s = $this->s; $h = '';
        foreach ($s->lines('heroLinks') as $l) {
            $l = array_pad($l, 4, ''); if ($l[1] === '') continue;
            $u = rtrim($l[3], '/') === 'about/editorialTeam' ? $this->boardUrl() : self::link($l[3]);
            $h .= '<li><a href="' . self::e($u) . '"><span class="md-tile">' . self::icon($l[0]) . '</span><span><strong>' . self::e($l[1]) . '</strong>' . ($l[2] !== '' ? '<small>' . self::e($l[2]) . '</small>' : '') . '</span></a></li>';
        }
        if ($h === '') return '';
        return '<div class="md-start">' . ($s->get('heroCardTitle') !== '' ? '<h2>' . self::e($s->get('heroCardTitle')) . '</h2>' : '') . ($s->get('heroCardText') !== '' ? '<p>' . self::e($s->get('heroCardText')) . '</p>' : '') . '<ul>' . $h . '</ul></div>';
    }

    /** The same links as a row below the banner, when they are not in the banner itself. */
    private function quick()
    {
        $s = $this->s;
        if (!$s->get('quickOn') || (!$this->portal() && $s->get('heroOn') && $s->get('heroArt') === 'links')) return '';
        $h = $this->startCard();
        return $h === '' ? '' : '<section class="md-quick"><div class="md-in">' . $h . '</div></section>';
    }

    /** Questions and answers that open one by one. */
    private function faq()
    {
        $s = $this->s; $h = '';
        foreach ($s->lines('faqItems') as $x) if ($x[1] !== '') $h .= '<details><summary>' . self::e($x[0]) . '</summary><p>' . self::e($x[1]) . '</p></details>';
        if ($h === '') return '';
        return '<section class="md-band md-faq"><div class="md-in"><div class="md-sec-head">' . self::eyebrow($s->get('faqEyebrow')) . ($s->get('faqTitle') !== '' ? '<h2>' . self::e($s->get('faqTitle')) . '</h2>' : '') . '</div><div class="md-faq-list">' . $h . '</div></div></section>';
    }

    /** The last invitation above the footer. */
    private function closing()
    {
        $s = $this->s;
        if ($this->portal() || !$s->get('closeOn') || $s->get('closeTitle') . $s->get('closeText') === '') return '';
        $b = ($s->get('submitLabel') !== '' ? $this->submit() : '') . ($s->get('closeBtn') !== '' ? '<a class="md-ghost" href="' . self::e(self::link($s->get('closeBtnUrl'))) . '">' . self::e($s->get('closeBtn')) . '</a>' : '');
        return '<section class="md-close"><div class="md-in"><div class="md-close-box"><h2>' . self::e($s->get('closeTitle')) . '</h2>' . ($s->get('closeText') !== '' ? '<p>' . nl2br(self::e($s->get('closeText'))) . '</p>' : '') . ($b ? '<div class="md-acts">' . $b . '</div>' : '') . '</div></div></section>';
    }

    /** From submission to publication, in two to four steps. */
    private function steps()
    {
        $s = $this->s; $h = ''; $l = array_slice($s->lines('heroSteps'), 0, 4);
        if (!$s->get('stepsOn') || count($l) < 2) return '';
        foreach ($l as $x) $h .= '<li><h3>' . self::e($x[0]) . '</h3>' . ($x[1] !== '' ? '<p>' . self::e($x[1]) . '</p>' : '') . '</li>';
        return '<section class="md-band md-steps"><div class="md-in"><div class="md-sec-head">' . self::eyebrow($s->get('stepsEyebrow')) . ($s->get('stepsTitle') !== '' ? '<h2>' . self::e($s->get('stepsTitle')) . '</h2>' : '') . '</div><ol class="is-' . count($l) . '">' . $h . '</ol></div></section>';
    }

    /** The dark section: reasons and numbers. */
    private function why()
    {
        $s = $this->s; $h = ''; $n = '';
        foreach ($s->lines('whyItems') as $x) if ($x[1] !== '') $h .= '<li>' . (self::icon($x[0]) ? '<span class="md-tile">' . self::icon($x[0]) . '</span>' : '') . '<h3>' . self::e($x[1]) . '</h3>' . ($x[2] !== '' ? '<p>' . self::e($x[2]) . '</p>' : '') . '</li>';
        foreach ($s->lines('whyStats') as $x) if ($x[0] !== '') $n .= '<li><strong>' . self::e($x[0]) . '</strong><span>' . self::e($x[1]) . '</span></li>';
        if ($h . $n === '') return '';
        return '<section class="md-band md-why">' . '<div class="md-in"><div class="md-sec-head">' . self::eyebrow($s->get('whyEyebrow')) . ($s->get('whyTitle') !== '' ? '<h2>' . self::e($s->get('whyTitle')) . '</h2>' : '') . ($s->get('whyText') !== '' ? '<p>' . nl2br(self::e($s->get('whyText'))) . '</p>' : '') . '</div>'
            . ($h ? '<ul class="md-why-items">' . $h . '</ul>' : '') . ($n ? '<ul class="md-why-stats">' . $n . '</ul>' : '') . '</div></section>';
    }

    private function cover()
    {
        $i = $this->tm ? $this->tm->getTemplateVars('issue') : null;
        $u = $i && method_exists($i, 'getLocalizedCoverImageUrl') ? $i->getLocalizedCoverImageUrl() : '';
        return $u ? '<a class="md-cover" href="' . self::e(Compat::pageUrl(Compat::request(), 'issue', 'current')) . '"><img src="' . self::e($u) . '" alt="' . self::e($i->getIssueIdentification()) . '"></a>' : '';
    }

    private function search()
    {
        $c = Compat::request()->getContext();
        $y = Compat::select('SELECT MIN(year) AS a, MAX(year) AS b FROM issues WHERE journal_id = ? AND published = 1 AND year > 0', [(int) $c->getId()]);
        $a = (int) ($y[0]['a'] ?? 0); $b = (int) ($y[0]['b'] ?? 0); $opt = '<option value="">' . self::e(__('common.all')) . '</option>';
        for ($i = $b; $a && $i >= max($a, $b - 60); $i--) $opt .= '<option value="' . $i . '">' . $i . '</option>';
        $f = function ($id, $label, $ctl) { return '<div class="md-f is-' . $id . '"><label for="md-' . $id . '">' . self::e($label) . '</label>' . $ctl . '</div>'; };
        return '<div class="md-find"><form class="md-search md-in" role="search" method="get" action="' . self::e(strtok(Compat::pageUrl(Compat::request(), 'search'), '?')) . '">'
            . $f('query', __('common.search'), '<input id="md-query" name="query" type="search" placeholder="' . self::e($this->s->get('searchHint')) . '">')
            . $f('authors', __('search.author'), '<input id="md-authors" name="authors" type="text">')
            . ($b ? $f('year', __('common.year') === '##common.year##' ? 'Year' : __('common.year'), '<select id="md-year">' . $opt . '</select>') : '')
            . '<button type="submit">' . self::e(__('common.search')) . '</button></form></div>';
    }

    public function sidebar($smarty, $draft)
    {
        $r = Compat::request(); $c = $r->getContext(); $s = $this->s; $out = '';
        $page = (string) $r->getRequestedPage();
        if ($s->get('ctaOn') && in_array($page, ['', 'index', 'issue', 'article', 'about'], true) && $s->get('ctaTitle') . $s->get('ctaText') !== '') {
            $out .= '<div class="pkp_block md-cta"><h2 class="title">' . self::e($s->get('ctaTitle')) . '</h2><div class="content"><p>' . nl2br(self::e($s->get('ctaText'))) . '</p><a class="md-btn" href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('submitLabel') ?: __('about.onlineSubmissions.newSubmission')) . '</a></div></div>';
        }
        if ($this->portal()) $out .= $this->connect();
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

    private function logos()
    {
        $h = '';
        foreach ($this->s->lines('logos') as $l) {
            $u = self::link($l[2]); $img = preg_match('#^(https?:)?/#i', $l[1]) ? '<img src="' . self::e($l[1]) . '" alt="' . self::e($l[0]) . '" loading="lazy">' : self::e($l[0]);
            if ($img !== '') $h .= '<li>' . ($u ? '<a href="' . self::e($u) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img) . '</li>';
        }
        return $h === '' ? '' : '<section class="md-band md-logos"><div class="md-in">' . ($this->s->get('logosTitle') !== '' ? '<h2>' . self::e($this->s->get('logosTitle')) . '</h2>' : '') . '<ul>' . $h . '</ul></div></section>';
    }

    private function footer()
    {
        $s = $this->s; $c = Compat::request()->getContext(); $h = '';
        $about = $s->get('footerAbout'); $contact = $s->get('footerContact'); $links = ''; $soc = '';
        foreach ($s->lines('footerLinks') as $l) if ($l[0] !== '') $links .= '<li><a href="' . self::e(self::link($l[1])) . '">' . self::e($l[0]) . '</a></li>';
        foreach ($s->lines('social') as $l) if ($l[0] !== '' && self::link($l[1])) $soc .= '<li><a href="' . self::e(self::link($l[1])) . '" target="_blank" rel="noopener">' . self::e($l[0]) . '</a></li>';
        if ($this->portal()) return $this->portalFoot($about, $contact, $links, $soc);
        if ($about . $contact . $links . $soc === '') return '';
        $h .= '<div><strong class="md-foot-name">' . self::e($c->getLocalizedName()) . '</strong>' . ($about !== '' ? '<p>' . nl2br(self::e($about)) . '</p>' : '') . ($soc ? '<ul class="md-social">' . $soc . '</ul>' : '') . '</div>';
        if ($links) $h .= '<div><ul>' . $links . '</ul></div>';
        if ($contact !== '') $h .= '<div><h2>' . self::e(__('about.contact')) . '</h2><p>' . self::mails($contact) . '</p></div>';
        return '<div class="md-foot">' . $h . '</div>';
    }
}
