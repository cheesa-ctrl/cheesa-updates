<?php

/**
 * @file plugins/generic/cheesaGuide/CheesaGuideSettingsForm.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class CheesaGuideSettingsForm
 * @ingroup plugins_generic_cheesaGuide
 *
 * @brief Pengaturan: akun sasaran, judul, isi panduan.
 */

import('lib.pkp.classes.form.Form');

class CheesaGuideSettingsForm extends Form {

	/** @var int */
	protected $_contextId;

	/** @var CheesaGuidePlugin */
	protected $_plugin;

	function __construct($plugin, $contextId) {
		$this->_contextId = $contextId;
		$this->_plugin = $plugin;
		parent::__construct($plugin->getTemplateResource('settings.tpl'));
		$this->addCheck(new FormValidatorPost($this));
		$this->addCheck(new FormValidatorCSRF($this));
	}

	function initData() {
		$this->setData('accounts', (string) $this->_plugin->getSetting($this->_contextId, 'accounts'));
		$this->setData('guideTitle', (string) $this->_plugin->getSetting($this->_contextId, 'guideTitle'));
		$this->setData('guideContent', (string) $this->_plugin->getSetting($this->_contextId, 'guideContent'));
		$this->setData('everyVisit', (bool) $this->_plugin->getSetting($this->_contextId, 'everyVisit'));
	}

	function readInputData() {
		$this->readUserVars(['accounts', 'guideTitle', 'guideContent', 'everyVisit']);
	}

	function fetch($request, $template = null, $display = false) {
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign('pluginName', $this->_plugin->getName());
		return parent::fetch($request, $template, $display);
	}

	function execute(...$functionArgs) {
		$this->_plugin->updateSetting($this->_contextId, 'accounts', trim((string) $this->getData('accounts')), 'string');
		$this->_plugin->updateSetting($this->_contextId, 'guideTitle', trim((string) $this->getData('guideTitle')), 'string');
		$this->_plugin->updateSetting($this->_contextId, 'guideContent', (string) $this->getData('guideContent'), 'string');
		$this->_plugin->updateSetting($this->_contextId, 'everyVisit', $this->getData('everyVisit') ? 1 : 0, 'bool');
		parent::execute(...$functionArgs);
	}
}
