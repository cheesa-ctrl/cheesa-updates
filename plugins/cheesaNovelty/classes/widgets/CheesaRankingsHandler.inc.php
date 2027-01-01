<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/widgets/CheesaRankingsHandler.inc.php
 *
 * Halaman publik /rankings: artikel yang paling banyak dibaca dan diunduh.
 */

import('classes.handler.Handler');

class CheesaRankingsHandler extends Handler {

	/** @var CheesaNoveltyThemePlugin */
	public static $theme;

	public function index($args, $request) {
		$context = $request->getContext();
		if (!$context || $args) $request->getDispatcher()->handle404();
		$this->setupTemplate($request);
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign(['chRankHtml' => self::$theme->articles($context->getId())->page($request), 'chRankTitle' => self::$theme->extra('chRankTitle') ?: 'Article Rankings']);
		$templateMgr->display(self::$theme->getTemplateResource('rankingsPage.tpl'));
	}
}
