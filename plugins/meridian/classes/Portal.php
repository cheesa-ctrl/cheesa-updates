<?php

/**
 * The journal portal style: search in the header, a wide menu, one featured article and cards with the newest articles.
 */

namespace Meridian;

trait Portal
{
    private function portal() { return $this->s->get('style') === 'portal'; }
    private function calm() { return $this->portal() || in_array($this->s->get('ornament'), ['none', 'sun'], true); }

    /** Search and the wide menu in the header, cards at the top of the home page. */
    private function portalParts($html)
    {
        $s = $this->s; $this->feat = $this->home ? $this->feature() : '';
        if ($s->get('searchOn')) $html = self::put($html, '#<nav class="pkp_site_nav_menu"#', null, $this->headSearch());
        if ($s->get('megaOn')) $html = self::put($html, '#<ul id="navigationPrimary"[^>]*>#', '', '$1' . $this->mega());
        if ($this->home) $html = self::put($html, '#<div class="page_index_journal"[^>]*>#', '', '$1' . $this->articles());
        return $html;
    }

    private function headSearch()
    {
        $u = self::e(strtok(Compat::pageUrl(Compat::request(), 'search'), '?')); $l = self::e(__('common.search'));
        return '<form class="md-hs" role="search" method="get" action="' . $u . '"><label class="pkp_screen_reader" for="md-hs">' . $l . '</label><div><input id="md-hs" name="query" type="search" placeholder="' . self::e($this->s->get("searchHint")) . '">'
            . '<button type="submit" aria-label="' . $l . '"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg></button></div><a href="' . $u . '">' . self::e(self::words('search.advancedSearchMore', 'Advanced search')) . '</a></form>';
    }

    /** A text of OJS, or ours when this version does not have it. */
    private static function words($key, $else) { $t = (string) __($key); return $t === '' || strpos($t, '##') === 0 ? $else : $t; }

    /** Lines "Group|Text|Address" as titled columns, next to an invitation. */
    private function mega()
    {
        $s = $this->s; $g = []; $h = '';
        foreach ($s->lines('megaLinks') as $l) if ($l[1] !== '' && $l[2] !== '') $g[$l[0]][] = '<a href="' . self::e(rtrim($l[2], '/') === 'about/editorialTeam' ? $this->boardUrl() : self::link($l[2])) . '">' . self::e($l[1]) . '</a>';
        foreach ($g as $t => $a) $h .= '<li class="md-mg">' . ($t !== '' ? '<strong>' . self::e($t) . '</strong>' : '') . implode('', $a) . '</li>';
        if ($s->get('megaLabel') === '' || $h === '') return '';
        if ($s->get('megaTitle') . $s->get('megaText') !== '') $h .= '<li class="md-mg md-mp">' . ($s->get('megaTitle') !== '' ? '<strong>' . self::e($s->get('megaTitle')) . '</strong>' : '') . ($s->get('megaText') !== '' ? '<p>' . nl2br(self::e($s->get('megaText'))) . '</p>' : '')
            . '<span>' . ($s->get('megaBtn') !== '' ? '<a class="is-plain" href="' . self::e(self::link($s->get('megaBtnUrl'))) . '">' . self::e($s->get('megaBtn')) . '</a>' : '') . ($s->get('submitLabel') !== '' ? '<a class="is-main" href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('submitLabel')) . '</a>' : '') . '</span></li>';
        return '<li class="md-mega"><a href="' . self::e($this->submitUrl()) . '">' . self::e($s->get('megaLabel')) . '</a><ul>' . $h . '</ul></li>';
    }

    private $featured = 0, $feat = '';

    private function cid() { return (int) Compat::request()->getContext()->getId(); }

    /** One article, or an own message, with a large image. */
    private function feature()
    {
        $s = $this->s; $cid = $this->cid(); $a = []; $src = $s->get('featSource');
        if (!$s->get('featOn')) return '';
        if ($src !== 'own') {
            $id = $src === 'article' ? [Articles::find($cid, $s->get('featId'))] : ($src === 'popular' ? array_slice($this->plugin->mdWidgets()->top($cid), 0, 1) : []);
            $a = Articles::rows($cid, $id, $this->plugin) ?: Articles::rows($cid, Articles::latest($cid, 1), $this->plugin);
            $a = $a[0] ?? [];
            if (!$a) return '';
        }
        $own = $src === 'article' || $src === 'own'; $v = function ($k, $f) use ($s, $a, $own) { return $own && $s->get($k) !== '' ? $s->get($k) : ($a[$f] ?? ''); };
        $t = $v('featTitle', 'title'); $x = $v('featText', 'text'); $img = $v('featImage', 'image'); $u = $a ? $a['url'] : self::link($s->get('featUrl'));
        if ($t === '') return '';
        $this->featured = $a['id'] ?? 0;
        $meta = ($s->get('featLabel') !== '' ? '<b>' . self::e($s->get('featLabel')) . '</b>' : '') . ($a && $a['date'] ? '<time datetime="' . $a['day'] . '">' . $a['date'] . '</time>' : '');
        return '<section class="md-feat' . ($img ? '' : ' is-text') . '"><div class="md-in"><div class="md-feat-box">' . ($img ? '<a class="md-feat-img" href="' . self::e($u) . '" tabindex="-1" aria-hidden="true"><img src="' . self::e($img) . '" alt="" fetchpriority="high"></a>' : '')
            . '<div class="md-feat-text">' . ($meta ? '<p class="md-meta">' . $meta . '</p>' : '') . '<h2>' . ($u ? '<a href="' . self::e($u) . '">' . self::e($t) . '</a>' : self::e($t)) . '</h2>' . ($x !== '' ? '<p>' . self::e(Articles::cut($x, 180)) . '</p>' : '')
            . ($a && $a['authors'] !== '' ? '<p class="md-by">' . self::e($a['authors']) . '</p>' : '') . '</div></div></div></section>';
    }

    /** The invitation as a strip with one button. */
    private function call()
    {
        $s = $this->s; $b = $s->get('submitLabel');
        if (!$s->get('closeOn') || $s->get('closeTitle') . $s->get('closeText') === '') return '';
        return '<section class="md-call"><div class="md-in"><div class="md-call-box"><div>' . ($s->get('closeTitle') !== '' ? '<h2>' . self::e($s->get('closeTitle')) . '</h2>' : '') . ($s->get('closeText') !== '' ? '<p>' . nl2br(self::e($s->get('closeText'))) . '</p>' : '') . '</div>'
            . ($b !== '' ? '<a class="is-main" href="' . self::e($this->submitUrl()) . '">' . self::e($b) . '</a>' : '') . ($s->get('closeBtn') !== '' ? '<a href="' . self::e(self::link($s->get('closeBtnUrl'))) . '">' . self::e($s->get('closeBtn')) . '</a>' : '') . '</div></div></section>';
    }

    /** Social accounts as a block at the top of the sidebar. */
    private function connect()
    {
        $s = $this->s; $h = ''; $known = ['facebook' => 'facebook', 'instagram' => 'instagram', 'linkedin' => 'linkedin', 'youtube' => 'youtube-play', 'twitter' => 'twitter', 'telegram' => 'telegram', 'whatsapp' => 'whatsapp', 'github' => 'github', 'mail' => 'envelope-o', 'rss' => 'rss', 'researchgate' => 'graduation-cap', 'scholar' => 'graduation-cap'];
        if (!$s->get('socialSide')) return '';
        foreach ($s->lines('social') as $l) {
            if ($l[0] === '' || !($u = self::link($l[1]))) continue;
            $i = ''; foreach ($known as $k => $v) if ($i === '' && stripos($l[0] . ' ' . $l[1], $k) !== false) $i = '<i class="fa fa-' . $v . '" aria-hidden="true"></i>';
            $h .= '<li><a href="' . self::e($u) . '" target="_blank" rel="noopener">' . $i . '<span>' . self::e($l[0]) . '</span></a></li>';
        }
        return $h === '' ? '' : '<div class="pkp_block md-connect"><h2 class="title">' . self::e($s->get('socialTitle')) . '</h2><div class="content"><ul>' . $h . '</ul></div></div>';
    }

    /** Own links, or the keywords that the articles use most. */
    private function topics()
    {
        $s = $this->s; $h = '';
        if (!$s->get('topicsOn')) return '';
        foreach ($s->lines('topics') as $l) if ($l[0] !== '') $h .= '<li><a href="' . self::e($l[1] !== '' ? self::link($l[1]) : Compat::pageUrl(Compat::request(), 'search', null, null, ['query' => $l[0]])) . '">' . self::e($l[0]) . '</a></li>';
        if ($h === '') foreach ($this->plugin->mdWidgets()->topics(Compat::request()->getContext(), $s->get('topicsCount')) as $k) $h .= '<li><a href="' . self::e($k['url']) . '">' . self::e(mb_strtoupper(mb_substr($k['kw'], 0, 1)) . mb_substr($k['kw'], 1)) . '</a></li>';
        return $h === '' ? '' : '<nav class="md-topics" aria-label="' . self::e($s->get('topicsTitle') ?: 'Topics') . '"><div class="md-in">' . ($s->get('topicsTitle') !== '' ? '<strong>' . self::e($s->get('topicsTitle')) . '</strong>' : '') . '<ul>' . $h . '</ul></div></nav>';
    }

    private function articles()
    {
        $s = $this->s; $cid = $this->cid(); $n = max(1, min(48, $s->get('artCount'))); $src = $s->get('artSource'); $h = '';
        if (!$s->get('artOn')) return '';
        $i = $this->issue ?: Compat::currentIssue($cid);
        $ids = $src === 'popular' ? $this->plugin->mdWidgets()->top($cid) : Articles::latest($cid, $n + 1, $src === 'issue' && $i ? $i->getId() : 0);
        if (!$ids) $ids = Articles::latest($cid, $n + 1);
        $rest = array_values(array_diff($ids, [$this->featured])); if (!$rest) return '';
        $rows = Articles::rows($cid, array_slice($rest, 0, $n), $this->plugin); $mode = $s->get('artImages');
        $any = $mode === 'always' || ($mode === 'auto' && array_filter(array_column($rows, 'image')));
        foreach ($rows as $a) {
            $u = self::e($a['url']); $pic = '';
            if ($any) $pic = '<a class="md-art-img" href="' . $u . '" tabindex="-1" aria-hidden="true">' . ($a['image'] !== '' ? '<img src="' . self::e($a['image']) . '" alt="" loading="lazy">' : '<span>' . self::e(mb_strtoupper(mb_substr($a['title'], 0, 1))) . '</span>') . '</a>';
            $h .= '<article class="md-art' . ($pic ? '' : ' is-text') . '">' . $pic . '<div><p class="md-meta">' . ($a['section'] !== '' ? '<b>' . self::e($a['section']) . '</b>' : '<b></b>') . ($a['date'] ? '<time datetime="' . $a['day'] . '">' . $a['date'] . '</time>' : '') . '</p><h3><a href="' . $u . '">' . self::e($a['title']) . '</a></h3>'
                . ($s->get('artText') && $a['text'] !== '' ? '<p class="md-art-text">' . self::e(Articles::cut($a['text'], 170)) . '</p>' : '') . ($s->get('artAuthors') && $a['authors'] !== '' ? '<p class="md-by">' . self::e($a['authors']) . '</p>' : '') . '</div></article>';
        }
        $more = $i ? '<a href="' . self::e(Compat::pageUrl(Compat::request(), 'issue', 'current')) . '">' . self::e(self::words('journal.currentIssue', 'Current issue')) . ': ' . self::e(strip_tags($i->getIssueIdentification(['showTitle' => false]))) . '</a>' : '';
        return '<section class="md-arts"><div class="md-arts-head"><h2>' . self::e($s->get('artTitle')) . '</h2>' . $more . '</div><div class="md-arts-grid">' . $h . '</div></section>';
    }

    /** Cards for collections, calls for papers or events. */
    private function promos()
    {
        $s = $this->s; $h = '';
        if (!$this->portal()) return '';
        foreach ($s->lines('promos') as $l) {
            $l = array_pad($l, 4, ''); if ($l[1] === '') continue;
            $u = self::link($l[3]); $in = (preg_match('#^(https?:)?/#i', $l[0]) ? '<img src="' . self::e($l[0]) . '" alt="" loading="lazy">' : '') . '<div><h3>' . self::e($l[1]) . '</h3>' . ($l[2] !== '' ? '<p>' . self::e($l[2]) . '</p>' : '') . '</div>';
            $h .= '<li>' . ($u ? '<a href="' . self::e($u) . '">' . $in . '</a>' : '<div>' . $in . '</div>') . '</li>';
        }
        return $h === '' ? '' : '<section class="md-band md-promos"><div class="md-in">' . ($s->get('promosTitle') !== '' ? '<h2>' . self::e($s->get('promosTitle')) . '</h2>' : '') . '<ul>' . $h . '</ul></div></section>';
    }

    /** Footer with titled columns and one line about the journal. */
    private function portalFoot($about, $contact, $links, $soc)
    {
        $s = $this->s; $c = Compat::request()->getContext(); $line = []; $g = [];
        if ($links === '') { foreach ($s->lines('megaLinks') as $l) if ($l[1] !== '' && $l[2] !== '') $g[$l[0]][] = '<li><a href="' . self::e(rtrim($l[2], '/') === 'about/editorialTeam' ? $this->boardUrl() : self::link($l[2])) . '">' . self::e($l[1]) . '</a></li>'; }
        $h = '<div><strong class="md-foot-name">' . self::e(self::parts((string) $c->getLocalizedName())[0]) . '</strong>' . ($about !== '' ? '<p>' . nl2br(self::e($about)) . '</p>' : '') . ($soc ? '<ul class="md-social">' . $soc . '</ul>' : '') . '</div>';
        if ($links) $h .= '<div><ul>' . $links . '</ul></div>';
        foreach ($g as $t => $a) $h .= '<div>' . ($t !== '' ? '<h2>' . self::e($t) . '</h2>' : '') . '<ul>' . implode('', $a) . '</ul></div>';
        if ($contact !== '') $h .= '<div><h2>' . self::e(__('about.contact')) . '</h2><p>' . self::mails($contact) . '</p></div>';
        $line[] = (string) $c->getLocalizedName(); foreach (['onlineIssn' => 'e-ISSN', 'printIssn' => 'p-ISSN'] as $k => $t) if ($c->getData($k)) $line[] = $t . ' ' . $c->getData($k);
        if ((string) $c->getData('publisherInstitution') !== '') $line[] = (string) $c->getData('publisherInstitution');
        return '<div class="md-foot">' . $h . '</div><p class="md-foot-line">' . implode('', array_map(function ($x) { return '<span>' . self::e($x) . '</span>'; }, $line)) . '</p>';
    }
}
