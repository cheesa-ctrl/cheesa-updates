<?php

/**
 * Public pages of this theme: /scopusCitations and /peerReviewers.
 */

namespace Meridian;

if (!class_exists('Meridian\HandlerBase', false)) {
    if (class_exists('\APP\handler\Handler')) class_alias('\APP\handler\Handler', 'Meridian\HandlerBase');
    else { \import('classes.handler.Handler'); class_alias('\Handler', 'Meridian\HandlerBase'); }
}

class PageHandler extends HandlerBase
{
    const PAGES = ['scopusCitations' => 'Scopus citations', 'peerReviewers' => 'Reviewers'];

    /** The theme. */
    public static $theme;

    public function index($args, $request)
    {
        $c = $request->getContext(); $page = $request->getRequestedPage(); $html = '';
        if ($c && $page === 'scopusCitations') $html = self::$theme->mdWidgets()->scopusPage($c);
        if ($c && $page === 'peerReviewers' && ($rows = Board::rows(self::$theme->mdSettings()->get('reviewers')))) $html = Board::page($rows, true);
        if (!$html) Compat::notFound($request);
        $this->setupTemplate($request);
        $tm = Compat::cls('TemplateManager'); $tm = $tm::getManager($request);
        $tm->assign(['meridianTitle' => self::PAGES[$page], 'meridianHtml' => $html]);
        $tm->display(self::$theme->getTemplateResource('page.tpl'));
    }
}
