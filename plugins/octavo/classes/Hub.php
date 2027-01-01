<?php

/**
 * The home page and the menus: two menus with links and years, an opening with search, editors and numbers, and article cards to share.
 */

namespace Octavo;

trait Hub
{
    private function hubParts($html)
    {
        $s = $this->s;
        if ($s->get('menuOn')) $html = self::put($html, '#<ul id="navigationPrimary"[^>]*>#', '', '$1' . $this->menus());
        $r = Compat::request(); $y = (int) $r->getUserVar('year');
        if ($y > 1000 && $y < 3000 && $r->getRequestedPage() === 'issue' && $r->getRequestedOp() === 'archive') $html = $this->yearPage($html, $y);
        if ($this->home) $html = self::put($html, '#<div class="page_index_journal"[^>]*>#', '', '$1' . $this->articles() . $this->mostRead());
        return $html;
    }

    /** A text of OJS, or ours when this version does not have it. */
    private static function words($key, $else) { $t = (string) __($key); return $t === '' || strpos($t, '##') === 0 ? $else : $t; }

    private function menuLinks($name)
    {
        $h = [];
        foreach ($this->s->lines($name) as $l) if ($l[0] !== '' && $l[1] !== '') $h[] = '<li><a href="' . self::e(rtrim($l[1], '/') === 'about/editorialTeam' ? $this->boardUrl() : self::link($l[1])) . '">' . self::e($l[0]) . '</a></li>';
        return $h;
    }

    /** [first year, last year] of the published issues. */
    private function years()
    {
        $y = Compat::select('SELECT MIN(year) AS a, MAX(year) AS b FROM issues WHERE journal_id = ? AND published = 1 AND year > 0', [(int) Compat::request()->getContext()->getId()]);
        return [(int) ($y[0]['a'] ?? 0), (int) ($y[0]['b'] ?? 0)];
    }

    /** The archive with the issues of one year. */
    private function yearPage($html, $y)
    {
        $r = Compat::request(); $w = $this->plugin->ocWidgets(); $h = ''; $f = ['vol' => 'volume', 'no' => 'number'];
        $rows = Compat::select('SELECT * FROM issues WHERE journal_id = ? AND published = 1 AND year = ? ORDER BY date_published DESC, issue_id DESC LIMIT 200', [(int) $r->getContext()->getId(), $y]);
        if (!$rows) return $html;
        $t = $w->texts('issue_settings', 'issue_id', array_column($rows, 'issue_id'), ['title']);
        foreach ($rows as $i) {
            $n = []; foreach ($f as $k => $c) if ((string) $i[$c] !== '' && (int) $i['show_' . $c]) $n[] = self::words('issue.' . $k, ucfirst($k) . '.') . ' ' . $i[$c];
            $ti = Articles::plain($t[$i['issue_id']]['title'] ?? ''); $n = implode(' ', $n); $d = strtotime((string) $i['date_published']);
            $h .= '<li><h2><a href="' . self::e(Compat::pageUrl($r, 'issue', 'view', [(string) ($i['url_path'] ?? '') !== '' ? $i['url_path'] : $i['issue_id']])) . '">' . self::e($n !== '' ? $n . ' (' . $y . ')' : ($ti !== '' ? $ti : $y)) . '</a></h2>' . ($n !== '' && $ti !== '' ? '<p>' . self::e($ti) . '</p>' : '') . ($d ? '<p>' . date('j M Y', $d) . '</p>' : '') . '</li>';
        }
        $h = '<p class="oc-year-now"><strong>' . $y . '</strong> <a href="' . self::e(Compat::pageUrl($r, 'issue', 'archive')) . '">' . self::e(self::words('journal.viewAllIssues', 'View all issues')) . '</a></p><ul class="oc-year-list">' . $h . '</ul>';
        return preg_replace_callback('#<ul class="issues_archive">.*?</ul>\s*(?:<div class="cmp_pagination".*?</div>)?#s', function () use ($h) { return $h; }, $html, 1) ?? $html;
    }

    private function menus()
    {
        $s = $this->s; $h = ''; $r = Compat::request();
        if ($s->get('infoLabel') !== '' && ($l = $this->menuLinks('infoLinks'))) $h .= '<li class="oc-menu"><a href="' . self::e(Compat::pageUrl($r, 'about')) . '">' . self::e($s->get('infoLabel')) . '</a><ul' . (count($l) > 5 ? ' class="is-two"' : '') . '>' . implode('', $l) . '</ul></li>';
        $l = $this->menuLinks('browseLinks'); $y = $s->get('browseYears') ? $this->years() : [0, 0]; $n = '';
        for ($i = $y[1]; $y[0] && $i >= max($y[0], $y[1] - 29); $i--) $n .= '<a href="' . self::e(Compat::pageUrl($r, 'issue', 'archive', null, ['year' => $i])) . '">' . $i . '</a>';
        if ($n !== '') $l[] = '<li class="oc-years"><strong>' . self::e(self::words('common.year', 'Year')) . '</strong><span>' . $n . '</span></li>';
        if ($s->get('browseLabel') !== '' && $l) $h .= '<li class="oc-menu"><a href="' . self::e(Compat::pageUrl($r, 'issue', 'archive')) . '">' . self::e($s->get('browseLabel')) . '</a><ul>' . implode('', $l) . '</ul></li>';
        return $h;
    }

    /** The name of the journal, its search, the editors in chief and the numbers, then the description. */
    private function hubHero()
    {
        $s = $this->s; $c = Compat::request()->getContext();
        if (!$s->get('heroOn')) return '';
        $p = self::parts($s->get('heroTitle') !== '' ? $s->get('heroTitle') : (string) $c->getLocalizedName());
        $sum = (string) $c->getLocalizedData('description'); $text = $s->get('heroText') !== '' ? $s->get('heroText') : Articles::cut(Articles::plain($sum), 170); $img = $s->get('heroImage');
        $h = '<div class="oc-hh-main">' . self::eyebrow($s->get('heroBadge')) . '<h2>' . self::e($p[0]) . ($p[1] !== '' ? '<span>' . self::e($p[1]) . '</span>' : '') . '</h2>' . ($text !== '' ? '<p class="oc-hh-text">' . nl2br(self::e($text)) . '</p>' : '')
            . ($s->get('searchOn') ? $this->hubSearch() : '') . $this->chiefs() . '</div>';
        $f = $this->facts(); $orn = $s->get('ornament');
        $plants = $orn === 'none' ? '' : '<div class="oc-garden" aria-hidden="true">' . ($orn === 'sprig' ? self::sprig('') : self::leaf('is-a') . self::leaf('is-b')) . self::leaf('is-c') . ($orn === 'flower' ? self::flower('') : '') . '</div>';
        $h = '<section class="oc-hh' . ($img ? ' has-image' : '') . '"' . ($img ? ' style="--oc-img:url(&quot;' . self::e($img) . '&quot;)"' : '') . '>' . $plants . '<div class="oc-in' . ($f ? ' has-facts' : '') . '">' . $h . $f . '</div></section>';
        $long = Articles::plain($sum);
        if ($s->get('introOn') && mb_strlen($long) > 170) {
            $a = Articles::cut($long, 330); $more = mb_strlen($a) < mb_strlen($long) - 2;
            $h .= '<section class="oc-intro"><div class="oc-in">' . ($more ? '<details><summary><span>' . self::e($a) . '</span> <b>' . self::e($s->get('introMore') ?: 'Read more') . '</b></summary><div>' . Html::balance($sum) . '</div></details>' : '<p>' . self::e($long) . '</p>') . '</div></section>';
        }
        return $h;
    }

    private function hubSearch()
    {
        $u = self::e(strtok(Compat::pageUrl(Compat::request(), 'search'), '?')); $l = self::e(__('common.search'));
        return '<form class="oc-hs" role="search" method="get" action="' . $u . '"><label class="pkp_screen_reader" for="oc-hs">' . $l . '</label><input id="oc-hs" name="query" type="search" placeholder="' . self::e($this->s->get('searchHint')) . '"><button type="submit">' . $l . '</button></form>';
    }

    /** Editors whose role is chief editor, from the list of editors. */
    private function chiefs()
    {
        $h = ''; $n = 0;
        if (!$this->s->get('chiefOn')) return '';
        foreach (Board::rows($this->s->get('board')) as $r) {
            if ($n > 2 || !preg_match('/chief|ketua|lead|utama|principal|founding/iu', (string) ($r['role'] ?? '')) || preg_match('/vice|deputy|associate|wakil/iu', (string) $r['role'])) continue;
            $n++; $w = preg_split('/\s+/u', trim(preg_replace('/\b(prof|dr|ir|hj?)\b\.?/iu', '', (string) $r['name']))); $i = mb_strtoupper(mb_substr($w[0], 0, 1) . (count($w) > 1 ? mb_substr($w[1], 0, 1) : ''));
            $h .= '<li>' . (!empty($r['photo']) ? '<img src="' . self::e($r['photo']) . '" alt="" loading="lazy">' : '<i aria-hidden="true">' . self::e($i) . '</i>') . '<span><small>' . self::e($r['role']) . '</small><b>' . self::e($r['name']) . '</b></span></li>';
        }
        return $h === '' ? '' : '<ul class="oc-chiefs">' . $h . '</ul>';
    }

    /** Lines "Number|Text|Address", or the citation numbers of the dashboard. */
    private function facts()
    {
        $s = $this->s; $h = ''; $l = [];
        if (!$s->get('factsOn')) return '';
        foreach ($s->lines('facts') as $x) if ($x[0] !== '') $l[] = $x;
        if (!$l) {
            if ($s->get('scopusCiteScore') !== '') $l[] = [$s->get('scopusCiteScore'), trim('CiteScore ' . $s->get('scopusCiteYear')), $s->get('scopusUrl')];
            if ($s->get('scopusQuartile') !== '') $l[] = [$s->get('scopusQuartile'), 'Scopus quartile', $s->get('scopusUrl')];
            if ($s->get('scopusSjr') !== '') $l[] = [$s->get('scopusSjr'), 'SJR', ''];
            if ($s->get('scholarH') !== '') $l[] = [$s->get('scholarH'), 'h-index, Google Scholar', $s->get('scholarUrl')];
        }
        foreach (array_slice($l, 0, 4) as $x) { $in = '<strong>' . self::e($x[0]) . '</strong><span>' . self::e($x[1]) . '</span>'; $u = self::link($x[2]); $h .= '<li>' . ($u !== '' ? '<a href="' . self::e($u) . '">' . $in . '</a>' : '<div>' . $in . '</div>') . '</li>'; }
        return $h === '' ? '' : '<ul class="oc-facts is-' . min(4, count($l)) . '">' . $h . '</ul>';
    }

    private function share($a)
    {
        $x = rawurlencode($a['url']); $t = rawurlencode($a['title']); $h = '';
        $i = ['Bluesky' => ['https://bsky.app/intent/compose?text=' . $t . '%20' . $x, 'M12 10.8c-1.09-2.11-4.05-6.05-6.8-8C2.57.95 1.56 1.27.9 1.57.14 1.91 0 3.08 0 3.77c0 .69.38 5.65.62 6.48.82 2.73 3.72 3.66 6.39 3.36-3.91.58-7.39 2.01-2.83 7.08 5.01 5.19 6.87-1.11 7.82-4.31.95 3.2 2.05 9.27 7.73 4.31 4.27-4.31 1.17-6.5-2.74-7.08 2.67.3 5.57-.63 6.39-3.36.24-.83.62-5.79.62-6.48 0-.69-.14-1.86-.9-2.2-.66-.3-1.66-.62-4.3 1.24-2.75 1.94-5.71 5.88-6.8 7.99Z'],
            'X' => ['https://twitter.com/intent/tweet?text=' . $t . '&url=' . $x, 'M18.2 2.3h3.3l-7.2 8.2 8.5 11.2h-6.7l-5.2-6.8-6 6.8H1.7l7.7-8.8L1.2 2.3H8l4.7 6.2 5.5-6.2Zm-1.2 17.5h1.9L7 4.1h-2l12 15.7Z'],
            'Facebook' => ['https://www.facebook.com/sharer/sharer.php?u=' . $x, 'M13.6 22v-8.9h3l.5-3.6h-3.5V7.3c0-1 .3-1.7 1.7-1.7H17V2.4c-.3 0-1.4-.1-2.7-.1-2.7 0-4.5 1.6-4.5 4.6v2.6h-3v3.6h3V22h3.8Z'],
            'LinkedIn' => ['https://www.linkedin.com/sharing/share-offsite/?url=' . $x, 'M4.9 7.9a2.1 2.1 0 1 0 0-4.3 2.1 2.1 0 0 0 0 4.3ZM3.1 21h3.7V9.4H3.1V21ZM9.1 9.4V21h3.7v-6.1c0-1.6.7-2.5 2-2.5 1.2 0 1.8.9 1.8 2.5V21h3.7v-6.8c0-3.3-1.7-5-4.1-5-1.8 0-2.8 1-3.4 1.9V9.4H9.1Z']];
        foreach ($i as $n => $v) $h .= '<a href="' . self::e($v[0]) . '" target="_blank" rel="noopener" aria-label="' . $n . '" title="' . $n . '"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="' . $v[1] . '"/></svg></a>';
        return '<p class="oc-share">' . $h . '</p>';
    }

    private function articles()
    {
        $s = $this->s; $cid = (int) Compat::request()->getContext()->getId(); $n = max(1, min(48, $s->get('artCount'))); $h = ''; $mode = $s->get('artImages');
        if (!$s->get('artOn')) return '';
        $i = $this->issue ?: Compat::currentIssue($cid);
        $ids = Articles::latest($cid, $n, $s->get('artSource') === 'issue' && $i ? $i->getId() : 0) ?: Articles::latest($cid, $n);
        $rows = Articles::rows($cid, $ids, $this->plugin); if (!$rows) return '';
        $any = $mode === 'always' || ($mode === 'auto' && array_filter(array_column($rows, 'image')));
        foreach ($rows as $a) {
            $u = self::e($a['url']); $sec = $a['section'] !== '' ? '<b class="oc-tag">' . self::e($a['section']) . '</b>' : '';
            $h .= '<article class="oc-art">' . ($any ? '<a class="oc-art-img" href="' . $u . '" tabindex="-1" aria-hidden="true">' . ($a['image'] !== '' ? '<img src="' . self::e($a['image']) . '" alt="" loading="lazy">' : '<span>' . self::e(mb_strtoupper(mb_substr($a['title'], 0, 1))) . '</span>') . '</a>' : '')
                . '<div class="oc-art-in">' . $sec . '<h3><a href="' . $u . '">' . self::e($a['title']) . '</a></h3>' . ($s->get('artAuthors') && $a['authors'] !== '' ? '<p class="oc-by">' . self::e($a['authors']) . '</p>' : '')
                . ($s->get('artText') && $a['text'] !== '' ? '<p class="oc-art-text">' . self::e(Articles::cut($a['text'], 190)) . '</p>' : '')
                . '<div class="oc-art-foot"><p>' . ($a['date'] ? '<time datetime="' . $a['day'] . '">' . $a['date'] . '</time>' : '') . ($a['doi'] !== '' ? '<a href="https://doi.org/' . self::e($a['doi']) . '">' . self::e($a['doi']) . '</a>' : '') . '</p>' . ($s->get('artShare') ? $this->share($a) : '') . '</div></div></article>';
        }
        $v = $s->get('artView');
        $tog = '<div class="oc-views" role="group" aria-label="Layout" hidden>' . implode('', array_map(function ($x) use ($v) {
            return '<button type="button" data-view="' . $x[0] . '" aria-label="' . $x[1] . '" aria-pressed="' . ($v === $x[0] ? 'true' : 'false') . '"><svg viewBox="0 0 20 20" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="' . $x[2] . '"/></svg></button>';
        }, [['grid', 'Grid', 'M2 2h7v7H2zM11 2h7v7h-7zM2 11h7v7H2zM11 11h7v7h-7z'], ['list', 'List', 'M2 3h4v4H2zM8 4h10v2H8zM2 8h4v4H2zM8 9h10v2H8zM2 13h4v4H2zM8 14h10v2H8z']])) . '</div>';
        $more = $i ? '<a href="' . self::e(Compat::pageUrl(Compat::request(), 'issue', 'current')) . '">' . self::e(self::words('journal.currentIssue', 'Current issue')) . ': ' . self::e(strip_tags($i->getIssueIdentification(['showTitle' => false]))) . '</a>' : '';
        return '<section class="oc-arts is-' . self::e($v) . '"><div class="oc-arts-head"><h2>' . self::e($s->get('artTitle')) . '</h2>' . $more . $tog . '</div><div class="oc-arts-list">' . $h . '</div></section>';
    }

    /** Hidden until OJS has counted views. */
    private function mostRead()
    {
        $s = $this->s; $cid = (int) Compat::request()->getContext()->getId(); $h = '';
        if (!$s->get('readOn')) return '';
        foreach (Articles::rows($cid, array_slice($this->plugin->ocWidgets()->top($cid), 0, max(1, min(20, $s->get('readCount')))), $this->plugin) as $a)
            $h .= '<li><div><h3><a href="' . self::e($a['url']) . '">' . self::e($a['title']) . '</a></h3><p>' . self::e(implode(' · ', array_filter([$a['authors'], $a['date']]))) . '</p></div></li>';
        return $h === '' ? '' : '<section class="oc-read"><h2>' . self::e($s->get('readTitle')) . '</h2><ol>' . $h . '</ol></section>';
    }

    private function partners() { return $this->logos('partners', 'partnersTitle'); }

    /** Footer with the links of the two menus, contact, accounts and one button. */
    private function hubFoot($about, $contact, $links, $soc)
    {
        $s = $this->s; $c = Compat::request()->getContext(); $line = [];
        $h = '<div class="is-first"><strong class="oc-foot-name">' . self::e(self::parts((string) $c->getLocalizedName())[0]) . '</strong>' . ($about !== '' ? '<p>' . nl2br(self::e($about)) . '</p>' : '')
            . ($s->get('alertsLabel') !== '' ? '<a class="oc-alerts" href="' . self::e(self::link($s->get('alertsUrl'))) . '">' . self::e($s->get('alertsLabel')) . '</a>' : '') . '</div>';
        if ($links !== '') $h .= '<div><ul>' . $links . '</ul></div>';
        else foreach (['info', 'browse'] as $k) if ($l = $this->menuLinks($k . 'Links')) $h .= '<div>' . ($s->get($k . 'Label') !== '' ? '<h2>' . self::e($s->get($k . 'Label')) . '</h2>' : '') . '<ul>' . implode('', $l) . '</ul></div>';
        if ($contact . $soc !== '') $h .= '<div>' . '<h2>' . self::e(__('about.contact')) . '</h2>' . ($contact !== '' ? '<p>' . self::mails($contact) . '</p>' : '') . ($soc ? '<ul class="oc-social">' . $soc . '</ul>' : '') . '</div>';
        $line[] = (string) $c->getLocalizedName(); foreach (['onlineIssn' => 'e-ISSN', 'printIssn' => 'p-ISSN'] as $k => $t) if ($c->getData($k)) $line[] = $t . ' ' . $c->getData($k);
        if ((string) $c->getData('publisherInstitution') !== '') $line[] = (string) $c->getData('publisherInstitution');
        return '<div class="oc-foot">' . $h . '</div><p class="oc-foot-line">' . implode('', array_map(function ($x) { return '<span>' . self::e($x) . '</span>'; }, $line)) . '</p>';
    }
}
