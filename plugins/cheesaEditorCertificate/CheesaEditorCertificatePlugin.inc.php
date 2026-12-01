<?php

/**
 * @file plugins/generic/cheesaEditorCertificate/CheesaEditorCertificatePlugin.inc.php
 *
 * CHEESA Editor Certificate — Surat Tugas / Sertifikat untuk editor & section editor.
 * Per artikel; diterbitkan setelah di-approve editor utama (Journal Manager).
 * Negara profil editor ID -> "SURAT TUGAS", selain ID -> "CERTIFICATE".
 * Editor melihat & mengunduh dokumennya sendiri dari akunnya.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CheesaEditorCertificatePlugin extends GenericPlugin {

	const PAGE = 'cheesaeditorcert';

	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('LoadHandler', [$this, 'loadPageHandler']);
			// jalankan paling akhir agar menu plugin lain (mis. "My Certificates" reviewer) sudah ada
			HookRegistry::register('TemplateManager::setupBackendPage', [$this, 'addBackendMenu'], defined('HOOK_SEQUENCE_LAST') ? HOOK_SEQUENCE_LAST : 0x300);
			// tata ulang posisi saat display (fase paling akhir) — plugin reviewer memakai hook ini juga
			HookRegistry::register('TemplateManager::display', [$this, 'reorderMenu'], defined('HOOK_SEQUENCE_LAST') ? HOOK_SEQUENCE_LAST : 0x300);
		}
		return $success;
	}

	public function getDisplayName() { return 'CHEESA Editor Certificate'; }

	public function getDescription() {
		return 'Surat Tugas (editor Indonesia) / Certificate (editor non-Indonesia) untuk editor & section editor, per artikel. Diterbitkan setelah disetujui editor utama; editor dapat melihat dan mengunduh dokumennya sendiri dari akunnya.';
	}

	public function loadPageHandler($hookName, $params) {
		if ($params[0] !== self::PAGE) return false;
		require_once(__DIR__ . '/pages/EditorCertHandler.inc.php');
		EditorCertHandler::$plugin = $this;
		define('HANDLER_CLASS', 'EditorCertHandler');
		return true;
	}

	public function pageUrl($request, $op = null, $params = null) {
		return $request->getDispatcher()->url($request, ROUTE_PAGE, null, self::PAGE, $op, null, $params);
	}

	/** Apakah pengguna ini editor utama (boleh approve & kelola semua). Default: Journal Manager. */
	public function isApprover($request) {
		if (Validation::isSiteAdmin()) return true;
		$c = $request->getContext(); $u = $request->getUser();
		if (!$c || !$u) return false;
		$ug = DAORegistry::getDAO('UserGroupDAO')->getByUserId($u->getId(), (int) $c->getId());
		while ($ug && ($g = $ug->next())) {
			if ((int) $g->getRoleId() === ROLE_ID_MANAGER) return true;
		}
		return false;
	}

	/** Apakah pengguna ini editor/section editor (punya menu "Surat Tugas Saya"). */
	public function isEditorRole($request) {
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
			$c = $request->getContext(); $u = $request->getUser();
			if (!$c || !$u) return false;
			$isApprover = $this->isApprover($request);
			$isEditor = $this->isEditorRole($request);
			if (!$isApprover && !$isEditor) return false;

			$tm = TemplateManager::getManager($request);
			$menu = $tm->getState('menu');
			if (!is_array($menu)) return false;
			$cur = $request->getRequestedPage() === self::PAGE;

			// (1) "Editor Certificates" (kelola) -> submenu grup "CHEESA Plugin", hanya editor utama.
			if ($isApprover) {
				if (!isset($menu['cheesaPlugin'])) {
					$parent = ['name' => 'CHEESA Plugin', 'submenu' => []];
					$new = []; $placed = false;
					foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'announcements') { $new['cheesaPlugin'] = $parent; $placed = true; } }
					if (!$placed) $new['cheesaPlugin'] = $parent;
					$menu = $new;
				}
				if (!isset($menu['cheesaPlugin']['submenu']) || !is_array($menu['cheesaPlugin']['submenu'])) $menu['cheesaPlugin']['submenu'] = [];
				$menu['cheesaPlugin']['submenu']['editorCertManage'] = ['name' => 'Editor Certificates', 'url' => $this->pageUrl($request), 'isCurrent' => $cur && $request->getRequestedOp() !== 'mine'];
			}

			// (2) "My Editor Certificate" -> nav atas, tepat SEBELUM "Issues" (item inti OJS,
			// namanya stabil) sehingga jatuh persis di bawah "My Certificates" reviewer.
			$mineItem = ['name' => 'My Editor Certificate', 'url' => $this->pageUrl($request, 'mine'), 'isCurrent' => $cur && $request->getRequestedOp() === 'mine'];
			$new = []; $placed = false;
			foreach ($menu as $k => $v) {
				if (!$placed && $k !== 'editorCertMine' && ($k === 'issues' || (is_array($v) && isset($v['name']) && strcasecmp(trim((string) $v['name']), 'Issues') === 0))) {
					$new['editorCertMine'] = $mineItem; $placed = true;
				}
				$new[$k] = $v;
			}
			if (!$placed) {
				// fallback: tepat setelah "Submissions"
				$new = []; foreach ($menu as $k => $v) { $new[$k] = $v; if (!$placed && $k === 'submissions') { $new['editorCertMine'] = $mineItem; $placed = true; } }
				if (!$placed) $new['editorCertMine'] = $mineItem;
			}
			$menu = $new;
			$tm->setState(['menu' => $menu]);
		} catch (\Throwable $e) {
			error_log('cheesaEditorCertificate menu: ' . $e->getMessage());
		}
		return false;
	}

	/**
	 * Tata ulang posisi "My Editor Certificate" di fase display (paling akhir),
	 * agar menang atas plugin lain yang juga memakai hook display.
	 * Target: tepat sebelum "Issues" (sehingga jatuh di bawah "My Certificates").
	 */
	public function reorderMenu($hookName, $args) {
		try {
			$tm = $args[0];
			if (!is_object($tm) || !method_exists($tm, 'getState')) return false;
			$menu = $tm->getState('menu');
			if (!is_array($menu) || !isset($menu['editorCertMine'])) return false;

			// Pisahkan ke dalam kelompok, lalu susun ulang:
			// Submissions -> Issues -> Announcements -> (semua sertifikat) -> sisanya.
			$subs = []; $iss = []; $ann = []; $pay = []; $certs = []; $mine = []; $rest = [];
			foreach ($menu as $k => $v) {
				$name = (is_array($v) && isset($v['name'])) ? strtolower(trim((string) $v['name'])) : '';
				if ($k === 'submissions' || $name === 'submissions') $subs[$k] = $v;
				elseif ($k === 'issues' || $name === 'issues') $iss[$k] = $v;
				elseif ($k === 'announcements' || $name === 'announcements') $ann[$k] = $v;
				elseif ($k === 'payments' || $name === 'payments') $pay[$k] = $v;
				elseif ($k === 'editorCertMine') $mine[$k] = $v;
				elseif (strpos($name, 'certificate') !== false) $certs[$k] = $v; // Review/My Certificates
				else $rest[$k] = $v;
			}
			$new = $subs + $iss + $ann + $pay + $certs + $mine + $rest;
			$tm->setState(['menu' => $new]);
		} catch (\Throwable $e) {
			error_log('cheesaEditorCertificate reorderMenu: ' . $e->getMessage());
		}
		return false;
	}

	/* ------------------------------------------------------------------ penyimpanan persetujuan */

	/** Peta persetujuan untuk satu jurnal: key "submissionId:userId" => ['by'=>, 'at'=>, 'no'=>]. */
	public function approvals($contextId) {
		$a = $this->getSetting($contextId, 'approvals');
		return is_array($a) ? $a : [];
	}

	public function isApproved($contextId, $submissionId, $userId) {
		$a = $this->approvals($contextId);
		return isset($a[(int) $submissionId . ':' . (int) $userId]);
	}

	public function setApproval($contextId, $submissionId, $userId, $data) {
		$a = $this->approvals($contextId);
		$key = (int) $submissionId . ':' . (int) $userId;
		if ($data === null) unset($a[$key]);
		else $a[$key] = $data;
		$this->updateSetting($contextId, 'approvals', $a, 'object');
	}

	/* ------------------------------------------------------------------ pengaturan tanda tangan & kop */

	public function conf($contextId, $key, $default = '') {
		$v = $this->getSetting($contextId, $key);
		return ($v === null || $v === '') ? $default : $v;
	}
}
