<?php

/**
 * @file plugins/generic/cheesaGuide/CheesaGuidePlugin.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class CheesaGuidePlugin
 * @ingroup plugins_generic_cheesaGuide
 *
 * @brief Menampilkan popup panduan untuk akun tertentu (mis. asesor akreditasi)
 *        saat login. Akun yang dituju, judul, dan isi panduan diatur di
 *        pengaturan plugin. Popup muncul sekali per sesi login.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CheesaGuidePlugin extends GenericPlugin {

	/**
	 * @copydoc Plugin::register()
	 */
	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if (!Config::getVar('general', 'installed') || defined('RUNNING_UPGRADE')) return $success;
		if ($success && $this->getEnabled($mainContextId)) {
			// Daftarkan output filter saat TemplateManager pertama dipakai.
			HookRegistry::register('TemplateManager::display', [$this, 'registerOutputFilter']);
		}
		return $success;
	}

	/** @var boolean */
	private $_filterRegistered = false;

	/**
	 * Pasang output filter Smarty sekali, agar bisa menyuntik HTML ke halaman.
	 * (Memodifikasi $output di hook display tidak berpengaruh karena OJS
	 * merender ulang; output filter adalah cara yang andal.)
	 */
	public function registerOutputFilter($hookName, $args) {
		if ($this->_filterRegistered) return false;
		$templateMgr = $args[0];
		if ($templateMgr && method_exists($templateMgr, 'registerFilter')) {
			$templateMgr->registerFilter('output', [$this, 'outputFilter']);
			$this->_filterRegistered = true;
		}
		return false;
	}

	public function getDisplayName() {
		return 'CHEESA Assessor Guide';
	}

	public function getDescription() {
		return 'Popup panduan untuk akun tertentu (mis. asesor akreditasi) saat login. Akun, judul, dan isi panduan diatur di pengaturan plugin.';
	}

	/**
	 * Smarty output filter: suntik modal panduan ke halaman penuh (ada </body>)
	 * untuk akun sasaran.
	 * @param $output string
	 * @param $templateMgr object (tidak dipakai)
	 * @return string
	 */
	public function outputFilter($output, $templateMgr = null) {
		try {
			if (!is_string($output) || strpos($output, '</body>') === false) return $output; // halaman penuh saja

			$request = Application::get()->getRequest();
			$user = $request->getUser();
			$context = $request->getContext();
			$contextId = $context ? (int) $context->getId() : CONTEXT_ID_NONE;

			// Tidak login (mis. setelah logout / halaman login): reset penanda
			// agar popup muncul lagi pada login berikutnya. Ini kunci keandalannya,
			// karena OJS memakai ulang sesi yang sama antar-login.
			if (!$user) {
				if (strpos($output, 'cheesaGuideReset') === false
						&& trim((string) $this->getSetting($contextId, 'accounts')) !== '') {
					$reset = '<script id="cheesaGuideReset">try{document.cookie="cheesaGuideShown=;path=/;max-age=0";}catch(e){}</script>';
					$output = str_replace('</body>', $reset . "\n</body>", $output);
				}
				return $output;
			}

			if (strpos($output, 'id="cheesaGuideOverlay"') !== false) return $output; // jangan dobel

			$accountsRaw = (string) $this->getSetting($contextId, 'accounts');
			if (trim($accountsRaw) === '') return $output;

			$targets = [];
			foreach (preg_split('/[\s,;]+/', mb_strtolower($accountsRaw)) as $t) {
				$t = trim($t);
				if ($t !== '') $targets[$t] = true;
			}
			$username = mb_strtolower((string) $user->getUsername());
			$email = mb_strtolower((string) $user->getEmail());
			if (!isset($targets[$username]) && !isset($targets[$email])) return $output;

			$everyVisit = (bool) $this->getSetting($contextId, 'everyVisit');
			$title = (string) $this->getSetting($contextId, 'guideTitle');
			if (trim($title) === '') $title = 'Panduan';
			$content = (string) $this->getSetting($contextId, 'guideContent');
			if (trim($content) === '') return $output;

			// Dedup "sekali per login" via cookie sesi di sisi klien. Penanda
			// di-reset pada halaman tanpa login (lihat di atas), jadi setiap login
			// baru pasti memunculkannya lagi.
			$output = str_replace('</body>', $this->_modalHtml($title, $content, $everyVisit) . "\n</body>", $output);
		} catch (\Throwable $e) {
			error_log('cheesaGuide: ' . $e->getMessage());
		}
		return $output;
	}

	/**
	 * Build the self-contained modal markup (HTML + CSS + JS).
	 * @param $title string
	 * @param $content string HTML yang diisi manajer
	 * @return string
	 */
	protected function _modalHtml($title, $content, $everyVisit = false) {
		$t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
		$every = $everyVisit ? '1' : '0';
		$css = '#cheesaGuideOverlay{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:2147483000;display:none;align-items:center;justify-content:center;padding:20px;}'
			. '#cheesaGuideOverlay.cg-show{display:flex;}'
			. '#cheesaGuideOverlay *{box-sizing:border-box;}'
			. '#cheesaGuideBox{background:#fff;max-width:720px;width:100%;max-height:88vh;border-radius:10px;box-shadow:0 10px 40px rgba(0,0,0,.3);display:flex;flex-direction:column;overflow:hidden;font-family:-apple-system,"Segoe UI",Roboto,Arial,sans-serif;}'
			. '#cheesaGuideBox .cg-hd{display:flex;align-items:center;gap:.5rem;padding:16px 20px;background:#006798;color:#fff;}'
			. '#cheesaGuideBox .cg-hd h3{margin:0;font-size:1.05rem;flex:1;}'
			. '#cheesaGuideBox .cg-x{background:transparent;border:0;color:#fff;font-size:1.5rem;line-height:1;cursor:pointer;padding:0 4px;}'
			. '#cheesaGuideBox .cg-bd{padding:20px;overflow:auto;line-height:1.6;color:#222;font-size:.95rem;}'
			. '#cheesaGuideBox .cg-bd img{max-width:100%;height:auto;}'
			. '#cheesaGuideBox .cg-ft{padding:12px 20px;border-top:1px solid #eee;text-align:right;}'
			. '#cheesaGuideBox .cg-ok{background:#006798;color:#fff;border:0;border-radius:6px;padding:.5rem 1.1rem;font-size:.95rem;cursor:pointer;}';
		$js = "(function(){var o=document.getElementById('cheesaGuideOverlay');if(!o)return;"
			. "function close(){if(o&&o.parentNode)o.parentNode.removeChild(o);}"
			. "var every='" . $every . "'==='1';"
			. "if(!every){if(/(^|;\\s*)cheesaGuideShown=1(;|$)/.test(document.cookie)){close();return;}"
			. "try{document.cookie='cheesaGuideShown=1;path=/';}catch(e){}}"
			. "o.className='cg-show';"
			. "o.addEventListener('click',function(e){if(e.target===o)close();});"
			. "var x=document.getElementById('cheesaGuideX');if(x)x.addEventListener('click',close);"
			. "var k=document.getElementById('cheesaGuideOk');if(k)k.addEventListener('click',close);"
			. "document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});})();";
		return '<div id="cheesaGuideOverlay"><style>' . $css . '</style>'
			. '<div id="cheesaGuideBox" role="dialog" aria-modal="true" aria-label="' . $t . '">'
			. '<div class="cg-hd"><h3>' . $t . '</h3><button type="button" id="cheesaGuideX" class="cg-x" aria-label="Tutup">&times;</button></div>'
			. '<div class="cg-bd">' . $content . '</div>'
			. '<div class="cg-ft"><button type="button" id="cheesaGuideOk" class="cg-ok">Mengerti</button></div>'
			. '</div><script>' . $js . '</script></div>';
	}

	//
	// Settings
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
		array_unshift($actions, new LinkAction(
			'settings',
			new AjaxModal(
				$router->url($request, null, null, 'manage', null, ['verb' => 'settings', 'plugin' => $this->getName(), 'category' => 'generic']),
				$this->getDisplayName()
			),
			'Pengaturan panduan',
			null
		));
		return $actions;
	}

	/**
	 * @copydoc Plugin::manage()
	 */
	public function manage($args, $request) {
		if ($request->getUserVar('verb') === 'settings') {
			import('lib.pkp.classes.core.JSONMessage');
			$context = $request->getContext();
			$this->import('CheesaGuideSettingsForm');
			$form = new CheesaGuideSettingsForm($this, $context ? $context->getId() : CONTEXT_ID_NONE);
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
