<?php
/**
 * @file plugins/generic/cheesaSubmissionRoles/CheesaSubmissionRolesPlugin.inc.php
 *
 * CHEESA Submission Roles — di dasbor Submissions (OJS 3.3) setiap baris diberi label peran pengguna
 * yang sedang login pada kiriman itu (Editor / Reviewer / Author / Assistant), ditambah tombol filter
 * "My role" di atas daftar. Hanya tampilan: data peran sudah dikirim OJS ke daftar; tidak ada query tambahan.
 */
import('lib.pkp.classes.plugins.GenericPlugin');

class CheesaSubmissionRolesPlugin extends GenericPlugin {

	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('TemplateManager::display', [$this, 'addAssets']);
		}
		return $success;
	}

	public function getDisplayName() { return 'CHEESA Submission Roles'; }

	public function getDescription() {
		return 'Marks each submission on the Submissions dashboard with your role on it (Editor, Reviewer, Author, Assistant) and adds a "My role" filter above the list. Display only.';
	}

	/** Hanya di halaman dasbor Submissions. */
	public function addAssets($hookName, $args) {
		$templateMgr = $args[0];
		$template = (string) $args[1];
		if ($template !== 'dashboard/index.tpl') return false;
		$request = Application::get()->getRequest();
		$base = $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/';
		$v = '?v=' . rawurlencode($this->ver());
		$templateMgr->addStyleSheet('cheesaSubmissionRoles', $base . 'roles.css' . $v, ['contexts' => 'backend']);
		$templateMgr->addJavaScript('cheesaSubmissionRoles', $base . 'roles.js' . $v, ['contexts' => 'backend']);
		return false;
	}

	private function ver() {
		return preg_match('#<release>\s*([0-9.]+)#', (string) @file_get_contents(__DIR__ . '/version.xml'), $m) ? $m[1] : '1';
	}
}
