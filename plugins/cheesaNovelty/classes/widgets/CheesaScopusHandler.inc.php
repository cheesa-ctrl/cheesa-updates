<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/widgets/CheesaScopusHandler.inc.php
 *
 * Halaman publik /scopusCitedness: grafik sitasi per tahun dan tabel artikel (data dari PDF Scopus).
 */

import('classes.handler.Handler');

class CheesaScopusHandler extends Handler {

	/** @var CheesaWidgets */
	public static $widgets;

	public function index($args, $request) {
		require_once(__DIR__ . '/CheesaWidgetRender.inc.php');
		$context = $request->getContext();
		$data = $context ? self::$widgets->scopusPageData($context, $request) : null;
		if (!$data) $request->getDispatcher()->handle404();
		$this->setupTemplate($request);
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->addJavaScript('jwScopusPage', self::$widgets->theme()->assetUrl($request, 'js/scopus-page.js'), ['contexts' => 'frontend']);
		$templateMgr->assign('jwScopusHtml', CheesaWidgetRender::scopusPage($data));
		$templateMgr->display(self::$widgets->theme()->getTemplateResource('scopusPage.tpl'));
	}
}
