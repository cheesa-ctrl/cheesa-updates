<?php

/**
 * @file plugins/generic/journalWidgets/JournalWidgetsSettingsForm.inc.php
 */

import('lib.pkp.classes.form.Form');

class JournalWidgetsSettingsForm extends Form {

	/** @var JournalWidgetsPlugin */
	public $plugin;

	public function __construct($plugin) {
		parent::__construct($plugin->getTemplateResource('settings.tpl'));
		$this->plugin = $plugin;
		$this->addCheck(new FormValidatorPost($this));
		$this->addCheck(new FormValidatorCSRF($this));
	}

	private function fields() { return array_values(array_diff(array_keys(JournalWidgetsPlugin::defaults()), JournalWidgetsPlugin::SCOPUS_LEGACY)); }

	public function initData() {
		$contextId = Application::get()->getRequest()->getContext()->getId();
		foreach ($this->fields() as $f) $this->setData($f, $this->plugin->opt($contextId, $f));
		parent::initData();
	}

	public function readInputData() {
		$this->readUserVars($this->fields());
		parent::readInputData();
	}

	public function fetch($request, $template = null, $display = false) {
		$tm = TemplateManager::getManager($request);
		$tm->assign('pluginName', $this->plugin->getName());
		$tm->assign('jwWidgets', JournalWidgetsPlugin::WIDGETS);
		$tm->assign('jwScopusStatus', $this->plugin->scopusStatus($request->getContext()->getId()));
		$js = [];
		foreach (['vendor/pdf.min.js', 'vendor/pdf.worker.min.js', 'scopus-parse.js', 'scopus-settings.js'] as $f) $js[] = $this->plugin->assetUrl($request, 'js/' . $f);
		$tm->assign('jwScopusJs', $js);
		return parent::fetch($request, $template, $display);
	}

	public function execute(...$functionArgs) {
		$request = Application::get()->getRequest();
		$contextId = $request->getContext()->getId();
		foreach ($this->fields() as $f) {
			$this->plugin->updateSetting($contextId, $f, trim((string) $this->getData($f)), 'string');
		}
		$this->plugin->clearCache($contextId);
		import('classes.notification.NotificationManager');
		$notificationMgr = new NotificationManager();
		$notificationMgr->createTrivialNotification($request->getUser()->getId(), NOTIFICATION_TYPE_SUCCESS);
		return parent::execute(...$functionArgs);
	}
}
