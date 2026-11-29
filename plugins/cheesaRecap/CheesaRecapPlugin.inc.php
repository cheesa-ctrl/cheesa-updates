<?php

/**
 * @file plugins/generic/cheesaRecap/CheesaRecapPlugin.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class CheesaRecapPlugin
 * @ingroup plugins_generic_cheesaRecap
 *
 * @brief Rekap editor & reviewer yang bekerja (berdasarkan penugasan), dengan
 *        filter tahun. Data OJS baru diambil dari database; data OJS lama bisa
 *        diimpor lewat CSV (lihat halaman pengaturan plugin).
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CheesaRecapPlugin extends GenericPlugin {

	const RECAP_PAGE = 'cheesaRecap';

	/**
	 * @copydoc Plugin::register()
	 */
	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if (!Config::getVar('general', 'installed') || defined('RUNNING_UPGRADE')) return $success;
		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('LoadHandler', [$this, 'loadHandler']);
			HookRegistry::register('TemplateManager::setupBackendPage', [$this, 'addBackendMenu']);
		}
		return $success;
	}

	/**
	 * @copydoc Plugin::getDisplayName()
	 */
	public function getDisplayName() {
		return 'CHEESA Recap (Rekap Kontributor)';
	}

	/**
	 * @copydoc Plugin::getDescription()
	 */
	public function getDescription() {
		return 'Rekap editor & reviewer yang bekerja dengan filter tahun. Data OJS baru dari database, data OJS lama lewat impor CSV.';
	}

	/**
	 * Menu "Rekap Kontributor" di sidebar dasbor, di bawah grup "CHEESA Plugin"
	 * (hanya untuk Manajer Jurnal / admin).
	 */
	public function addBackendMenu($hookName, $args) {
		try {
			$request = Application::get()->getRequest();
			$c = $request->getContext();
			$u = $request->getUser();
			if (!$c || !$u) return false;
			$allow = Validation::isSiteAdmin();
			if (!$allow) {
				$ug = DAORegistry::getDAO('UserGroupDAO')->getByUserId($u->getId(), (int) $c->getId());
				while ($ug && ($g = $ug->next())) {
					if (in_array((int) $g->getRoleId(), [ROLE_ID_MANAGER])) { $allow = true; break; }
				}
			}
			if (!$allow) return false;
			$tm = TemplateManager::getManager($request);
			$menu = $tm->getState('menu');
			if (!is_array($menu)) return false;
			if (!isset($menu['cheesaPlugin'])) {
				$parent = ['name' => 'CHEESA Plugin', 'submenu' => []];
				$new = [];
				$placed = false;
				foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'announcements') { $new['cheesaPlugin'] = $parent; $placed = true; } }
				if (!$placed) $new['cheesaPlugin'] = $parent;
				$menu = $new;
			}
			if (!isset($menu['cheesaPlugin']['submenu']) || !is_array($menu['cheesaPlugin']['submenu'])) $menu['cheesaPlugin']['submenu'] = [];
			$url = $request->getDispatcher()->url($request, ROUTE_PAGE, null, self::RECAP_PAGE, 'index');
			$menu['cheesaPlugin']['submenu']['cheesarecap'] = [
				'name' => 'Rekap Kontributor',
				'url' => $url,
				'isCurrent' => $request->getRequestedPage() === self::RECAP_PAGE,
			];
			$tm->setState(['menu' => $menu]);
		} catch (\Throwable $e) {
			error_log('cheesaRecap menu: ' . $e->getMessage());
		}
		return false;
	}

	/**
	 * LoadHandler: the recap page.
	 * @param $hookName string
	 * @param $args array [&$page, &$op, &$sourceFile]
	 * @return boolean
	 */
	public function loadHandler($hookName, $args) {
		if ($args[0] === self::RECAP_PAGE) {
			$this->import('pages.RecapHandler');
			RecapHandler::setPlugin($this);
			define('HANDLER_CLASS', 'RecapHandler');
			return true;
		}
		return false;
	}

	//
	// Settings (old-OJS CSV import)
	//
	/**
	 * @copydoc Plugin::getActions()
	 */
	public function getActions($request, $actionArgs) {
		$actions = parent::getActions($request, $actionArgs);
		if (!$this->getEnabled()) return $actions;
		$router = $request->getRouter();
		import('lib.pkp.classes.linkAction.LinkAction');
		import('lib.pkp.classes.linkAction.request.AjaxModal');
		import('lib.pkp.classes.linkAction.request.RedirectAction');
		array_unshift($actions,
			new LinkAction(
				'settings',
				new AjaxModal(
					$router->url($request, null, null, 'manage', null, ['verb' => 'settings', 'plugin' => $this->getName(), 'category' => 'generic']),
					$this->getDisplayName()
				),
				'Impor data OJS lama',
				null
			),
			new LinkAction(
				'openRecap',
				new RedirectAction($request->getDispatcher()->url($request, ROUTE_PAGE, null, self::RECAP_PAGE, 'index')),
				'Buka Rekap',
				null
			)
		);
		return $actions;
	}

	/**
	 * @copydoc Plugin::manage()
	 */
	public function manage($args, $request) {
		if ($request->getUserVar('verb') === 'settings') {
			import('lib.pkp.classes.core.JSONMessage');
			$context = $request->getContext();
			$this->import('CheesaRecapSettingsForm');
			$form = new CheesaRecapSettingsForm($this, $context->getId());
			if ($request->getUserVar('save')) {
				$form->readInputData();
				if ($form->validate()) {
					$form->execute();
					return new JSONMessage(true);
				}
			} else {
				$form->initData();
			}
			return new JSONMessage(true, $form->fetch($request));
		}
		return parent::manage($args, $request);
	}
}
