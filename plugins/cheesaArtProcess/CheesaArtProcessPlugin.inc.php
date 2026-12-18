<?php

/**
 * @file plugins/generic/cheesaArtProcess/CheesaArtProcessPlugin.inc.php
 *
 * CHEESA Article Process — halaman publik status proses artikel.
 * Daftar publik (ID, judul, tahap proses; Turnitin untuk yang terbit) di
 * /index.php/<jurnal>/artprocess, dan detail stepper per artikel.
 * Data ditarik langsung dari OJS. Editor mengisi Turnitin & menandai Payment.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CheesaArtProcessPlugin extends GenericPlugin {

	const PAGE = 'artprocess';

	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('LoadHandler', [$this, 'loadPageHandler']);
			HookRegistry::register('TemplateManager::setupBackendPage', [$this, 'addBackendMenu']);
		}
		return $success;
	}

	public function getDisplayName() { return 'CHEESA Article Process'; }

	public function getDescription() {
		return 'Halaman publik status proses artikel: daftar ID, judul, tahap yang sedang dijalani (plus hasil Turnitin untuk artikel terbit), dan detail progres 8 tahap per artikel. Data dari OJS; editor mengisi Turnitin dan menandai pembayaran.';
	}

	public function loadPageHandler($hookName, $params) {
		if ($params[0] !== self::PAGE) return false;
		require_once(__DIR__ . '/pages/ArtProcessHandler.inc.php');
		ArtProcessHandler::$plugin = $this;
		define('HANDLER_CLASS', 'ArtProcessHandler');
		return true;
	}

	public function pageUrl($request, $op = null, $path = null, $params = null) {
		return $request->getDispatcher()->url($request, ROUTE_PAGE, null, self::PAGE, $op, $path, $params);
	}

	/** Editor utama / pengelola (boleh mengisi Turnitin & payment). */
	public function canManage($request) {
		if (Validation::isSiteAdmin()) return true;
		$c = $request->getContext(); $u = $request->getUser();
		if (!$c || !$u) return false;
		$ug = DAORegistry::getDAO('UserGroupDAO')->getByUserId($u->getId(), (int) $c->getId());
		while ($ug && ($g = $ug->next())) {
			if (in_array((int) $g->getRoleId(), [ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR])) return true;
		}
		return false;
	}

	public function addBackendMenu($hookName, $args) {
		try {
			$request = Application::get()->getRequest();
			if (!$this->canManage($request)) return false;
			$tm = TemplateManager::getManager($request);
			$menu = $tm->getState('menu');
			if (!is_array($menu)) return false;
			if (!isset($menu['cheesaPlugin'])) {
				$parent = ['name' => 'CHEESA Plugin', 'submenu' => []];
				$new = []; $placed = false;
				foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'announcements') { $new['cheesaPlugin'] = $parent; $placed = true; } }
				if (!$placed) $new['cheesaPlugin'] = $parent;
				$menu = $new;
			}
			if (!isset($menu['cheesaPlugin']['submenu']) || !is_array($menu['cheesaPlugin']['submenu'])) $menu['cheesaPlugin']['submenu'] = [];
			$cur = $request->getRequestedPage() === self::PAGE;
			$menu['cheesaPlugin']['submenu']['artProcess'] = [
				'name' => 'Article Process',
				'url' => $this->pageUrl($request, 'manage'),
				'isCurrent' => $cur,
			];
			$tm->setState(['menu' => $menu]);
		} catch (\Throwable $e) {
			error_log('cheesaArtProcess menu: ' . $e->getMessage());
		}
		return false;
	}

	/* ------------------------------------------------------------------ penyimpanan data editor */

	public function dataMap($contextId, $key) {
		$v = $this->getSetting($contextId, $key);
		return is_array($v) ? $v : [];
	}

	public function setData($contextId, $key, array $map) {
		$this->updateSetting($contextId, $key, $map, 'object');
	}

	public function conf($contextId, $key, $default = '') {
		$v = $this->getSetting($contextId, $key);
		return ($v === null || $v === '') ? $default : $v;
	}
}
