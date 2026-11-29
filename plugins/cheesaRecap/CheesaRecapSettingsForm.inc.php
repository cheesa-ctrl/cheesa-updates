<?php

/**
 * @file plugins/generic/cheesaRecap/CheesaRecapSettingsForm.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class CheesaRecapSettingsForm
 * @ingroup plugins_generic_cheesaRecap
 *
 * @brief Impor data OJS lama (CSV) untuk rekap kontributor.
 */

import('lib.pkp.classes.form.Form');

class CheesaRecapSettingsForm extends Form {

	/** @var int */
	protected $_contextId;

	/** @var CheesaRecapPlugin */
	protected $_plugin;

	function __construct($plugin, $contextId) {
		$this->_contextId = $contextId;
		$this->_plugin = $plugin;
		parent::__construct($plugin->getTemplateResource('settings.tpl'));
		$this->addCheck(new FormValidatorPost($this));
		$this->addCheck(new FormValidatorCSRF($this));
	}

	function initData() {
		$this->setData('oldCsv', (string) $this->_plugin->getSetting($this->_contextId, 'oldCsv'));
	}

	function readInputData() {
		$this->readUserVars(['oldCsv']);
	}

	function fetch($request, $template = null, $display = false) {
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign('pluginName', $this->_plugin->getName());
		return parent::fetch($request, $template, $display);
	}

	function execute(...$functionArgs) {
		$this->_plugin->updateSetting($this->_contextId, 'oldCsv', trim((string) $this->getData('oldCsv')), 'string');
		parent::execute(...$functionArgs);
	}
}
