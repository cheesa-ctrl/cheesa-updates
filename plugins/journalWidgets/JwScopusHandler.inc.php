<?php

/**
 * @file plugins/generic/journalWidgets/JwScopusHandler.inc.php
 *
 * Halaman publik /scopusCitedness: grafik sitasi per tahun dan tabel artikel (data dari PDF Scopus).
 */

import('classes.handler.Handler');

class JwScopusHandler extends Handler {

	/** @var JournalWidgetsPlugin */
	public static $plugin;

	public function index($args, $request) {
		$context = $request->getContext();
		$data = $context ? self::$plugin->scopusPageData($context, $request) : null;
		if (!$data) $request->getDispatcher()->handle404();
		$this->setupTemplate($request);
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->addJavaScript('jwScopusPage', self::$plugin->assetUrl($request, 'js/scopus-page.js'), ['contexts' => 'frontend']);
		$templateMgr->assign('jwScopusHtml', JwRender::scopusPage($data));
		$templateMgr->display(self::$plugin->getTemplateResource('scopusPage.tpl'));
	}
}
