<?php

/**
 * @file plugins/generic/cheesaFullText/CheesaFullTextPlugin.inc.php
 *
 * CHEESA Full Text (OJS 3.3)
 * Naskah JATS XML yang diunggah sebagai galley ditampilkan sebagai teks lengkap HTML:
 *  - di halaman artikel (bagian "Full Text", menjadi tab di CHEESA Theme), dan
 *  - di halaman baca tersendiri saat tombol galley XML diklik (bukan mengunduh berkas mentah).
 * Gambar diambil dari berkas pendukung (dependent files) galley XML. Hasil konversi disimpan di cache.
 * Akses mengikuti aturan OJS: teks lengkap hanya tampil bila pembaca boleh mengakses galley.
 */

import('lib.pkp.classes.plugins.GenericPlugin');
require_once(__DIR__ . '/classes/CheesaJats.inc.php');
require_once(__DIR__ . '/classes/CheesaLicense.inc.php');

class CheesaFullTextPlugin extends GenericPlugin {

	const XML_TYPES = ['application/xml', 'text/xml', 'application/jats+xml'];
	const GEN_PAGE = 'cheesafulltext';

	public function register($category, $path, $mainContextId = null) {
		$success = parent::register($category, $path, $mainContextId);
		if ($success && $this->getEnabled($mainContextId) && !CheesaLicense::checkRequest(__DIR__)) {
			HookRegistry::register('ArticleHandler::view', [$this, 'onArticleView']);
			// sekali setelah pembaruan: bersihkan cache template halaman artikel (lihat clearOldCompiled)
			HookRegistry::register('TemplateManager::display', [$this, 'onDisplay'], defined('HOOK_SEQUENCE_LAST') ? HOOK_SEQUENCE_LAST : 768);
			HookRegistry::register('Templates::Article::Main', [$this, 'onArticleMain']);
			HookRegistry::register('ArticleHandler::view::galley', [$this, 'onGalleyView']);
			HookRegistry::register('LoadHandler', [$this, 'loadPageHandler']);
			HookRegistry::register('TemplateManager::setupBackendPage', [$this, 'addBackendMenu']);
			// Tombol Full Text di kartu terbitan & tombol Read Full Text di sidebar tidak dipakai lagi:
			// teks lengkap kini tampil langsung di halaman artikel (seperti PLOS).
		}
		return $success;
	}

	public function loadPageHandler($hookName, $params) {
		if ($params[0] !== self::GEN_PAGE) return false;
		require_once(__DIR__ . '/pages/FullTextHandler.inc.php');
		FullTextHandler::$plugin = $this;
		define('HANDLER_CLASS', 'FullTextHandler');
		return true;
	}

	public function genPageUrl($request, $op = null, $path = null, $params = null) {
		return $request->getDispatcher()->url($request, ROUTE_PAGE, null, self::GEN_PAGE, $op, $path, $params);
	}

	public function canManage($request) {
		if (Validation::isSiteAdmin()) return true;
		$c = $request->getContext(); $u = $request->getUser();
		if (!$c || !$u) return false;
		$ug = DAORegistry::getDAO('UserGroupDAO')->getByUserId($u->getId(), (int) $c->getId());
		while ($ug && ($g = $ug->next())) if (in_array((int) $g->getRoleId(), [ROLE_ID_MANAGER])) return true;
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
			$menu['cheesaPlugin']['submenu']['fullTextGen'] = [
				'name' => 'Full Text (DOCX→XML)',
				'url' => $this->genPageUrl($request, 'manage'),
				'isCurrent' => $request->getRequestedPage() === self::GEN_PAGE && strpos((string) $request->getRequestedOp(), 'layout') !== 0,
			];
			$menu['cheesaPlugin']['submenu']['articleLayout'] = [
				'name' => 'Article Layout',
				'url' => $this->genPageUrl($request, 'layout'),
				'isCurrent' => $request->getRequestedPage() === self::GEN_PAGE && strpos((string) $request->getRequestedOp(), 'layout') === 0,
			];
			$tm->setState(['menu' => $menu]);
		} catch (\Throwable $e) { error_log('cheesaFullText menu: ' . $e->getMessage()); }
		return false;
	}

	/* ---------------- XML hasil konversi DOCX (disimpan di public files) ---------------- */

	/** Peta: [ "submissionId" => ['active'=>bool,'created'=>ts,'title'=>str,'images'=>[names]] ] */
	public function genMap($contextId) {
		$m = $this->getSetting($contextId, 'generated');
		return is_array($m) ? $m : [];
	}
	public function genRecord($contextId, $sid) { $m = $this->genMap($contextId); return $m[(string) $sid] ?? null; }
	public function genActive($contextId, $sid) { $r = $this->genRecord($contextId, $sid); return $r && !empty($r['active']); }
	public function setGenRecord($contextId, $sid, $rec) {
		$m = $this->genMap($contextId);
		if ($rec === null) unset($m[(string) $sid]); else $m[(string) $sid] = $rec;
		$this->updateSetting($contextId, 'generated', $m, 'object');
	}

	/* ---------------- layout artikel (DOCX mengikuti berkas referensi) ---------------- */

	/** setelan 'layoutRefs' (berkas referensi) atau 'layouts' (hasil per artikel) */
	public function layoutData($contextId, $name) { $m = $this->getSetting($contextId, $name); return is_array($m) ? $m : []; }
	public function setLayoutData($contextId, $name, $key, $rec) {
		$m = $this->layoutData($contextId, $name);
		if ($rec === null) unset($m[(string) $key]); else $m[(string) $key] = $rec;
		$this->updateSetting($contextId, $name, $m, 'object');
	}
	/** folder privat (files_dir), tidak bisa dibuka langsung dari web */
	public function layoutDir($contextId) {
		$d = rtrim(Config::getVar('files', 'files_dir'), '/\\') . '/cheesaFullText/layout/' . (int) $contextId;
		if (!is_dir($d)) @mkdir($d, 0775, true);
		return $d;
	}

	private function pfm() { import('classes.file.PublicFileManager'); return new PublicFileManager(); }
	public function genBaseName($sid) { return 'cheesaft-' . (int) $sid; }

	/** Simpan XML + gambar hasil konversi ke public files jurnal. */
	public function storeGenerated($contextId, $sid, $xml, array $images) {
		$pfm = $this->pfm();
		$dir = $pfm->getContextFilesPath($contextId);
		if (!is_dir($dir)) @mkdir($dir, 0755, true);
		$base = $this->genBaseName($sid);
		@file_put_contents($dir . '/' . $base . '.xml', $xml);
		$names = [];
		foreach ($images as $name => $bytes) {
			$safe = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $name);
			@file_put_contents($dir . '/' . $base . '-' . $safe, $bytes);
			$names[$name] = $safe;
		}
		return $names; // originalName => storedSuffix
	}

	public function genXmlPath($contextId, $sid) {
		return $this->pfm()->getContextFilesPath($contextId) . '/' . $this->genBaseName($sid) . '.xml';
	}
	public function genPublicUrl($request, $contextId, $file) {
		return $request->getBaseUrl() . '/' . $this->pfm()->getContextFilesPath($contextId) . '/' . $file;
	}

	public function deleteGenerated($contextId, $sid) {
		$dir = $this->pfm()->getContextFilesPath($contextId);
		$base = $this->genBaseName($sid);
		foreach (glob($dir . '/' . $base . '*') ?: [] as $f) @unlink($f);
		$this->setGenRecord($contextId, $sid, null);
		$cdir = rtrim(Config::getVar('files', 'files_dir'), '/\\') . '/cheesaFullText/cache';
		foreach (glob($cdir . '/gen-' . (int) $sid . '-*.json') ?: [] as $f) @unlink($f);
	}

	/** Render XML hasil konversi -> array CheesaJats (dengan cache). */
	public function renderGenerated($request, $contextId, $sid) {
		$rec = $this->genRecord($contextId, $sid);
		$path = $this->genXmlPath($contextId, $sid);
		if (!$rec || !is_file($path)) return null;
		$cdir = rtrim(Config::getVar('files', 'files_dir'), '/\\') . '/cheesaFullText/cache';
		$key = 'gen-' . (int) $sid . '-' . md5((string) @filemtime($path) . '|' . CheesaJats::VERSION . '|' . $request->getBaseUrl());
		$cacheFile = $cdir . '/' . $key . '.json';
		if (is_file($cacheFile)) { $c = json_decode((string) @file_get_contents($cacheFile), true); if (is_array($c) && isset($c['html'])) return $c; }
		$xml = (string) @file_get_contents($path);
		if ($xml === '') return null;
		$images = isset($rec['images']) && is_array($rec['images']) ? $rec['images'] : [];
		$base = $this->genBaseName($sid);
		$conv = new CheesaJats();
		$conv->imageResolver = function ($href) use ($images, $request, $contextId, $base) {
			$name = basename(str_replace('\\', '/', $href));
			$suffix = $images[$name] ?? null;
			if (!$suffix) { // coba cocokkan tanpa memandang path
				foreach ($images as $orig => $suf) if (strcasecmp(basename($orig), $name) === 0) { $suffix = $suf; break; }
			}
			return $suffix ? $this->genPublicUrl($request, $contextId, $base . '-' . $suffix) : null;
		};
		$r = $conv->convert($xml);
		if (!$r) return null;
		if (!is_dir($cdir)) @mkdir($cdir, 0775, true);
		foreach (glob($cdir . '/gen-' . (int) $sid . '-*.json') ?: [] as $old) @unlink($old);
		@file_put_contents($cacheFile, json_encode($r));
		return $r;
	}

	public function wrapPublic(array $r, $readUrl = null) { return $this->wrap($r, $readUrl); }
	public function addAssetsPublic($request) { $this->addAssets($request); }

	public function getDisplayName() { return 'CHEESA Full Text'; }

	public function getDescription() {
		return 'Menampilkan naskah JATS XML (galley XML) sebagai teks lengkap HTML di halaman artikel dan di halaman baca tersendiri, lengkap dengan daftar isi, gambar, tabel, rumus, dan referensi. Juga menata naskah DOCX menjadi artikel siap terbit mengikuti berkas referensi jurnal.'
			. CheesaLicense::notice(CheesaLicense::checkRequest(__DIR__));
	}

	/* ---------------- hook ---------------- */

	/** Halaman artikel: muat CSS/JS hanya bila ada galley XML. */
	/** hasil render teks lengkap untuk artikel yang sedang dibuka (null = tidak ada) */
	private $ftReady = null;

	/**
	 * Artikel dengan teks lengkap aktif: halaman artikel diganti tampilan ala PLOS (header/footer tema tetap).
	 * Bila metadata tidak terbaca atau artikel tidak terbuka, kembali ke cara lama (bagian Full Text di halaman tema).
	 */
	public function onArticleView($hookName, $args) {
		try { return $this->prepareArticle($args); }
		catch (\Throwable $e) { $this->ftReady = null; error_log('cheesaFullText article: ' . $e->getMessage()); return false; }
	}

	private function prepareArticle($args) {
		$request = $args[0];
		$article = $args[2] ?? null;
		$publication = $args[3] ?? null;
		$context = $request->getContext();
		$cid = $context ? (int) $context->getId() : 0;
		if (!$article || !$cid) return false;
		$tm = TemplateManager::getManager($request);
		if ($tm->getTemplateVars('hasAccess') === false) return false;     // berlangganan: ikuti aturan akses OJS
		$r = null;
		$galley = $publication ? $this->xmlGalley($publication) : null;
		if ($galley) $r = $this->render($request, $article, $galley);
		elseif ($this->genActive($cid, $article->getId())) $r = $this->renderGenerated($request, $cid, $article->getId());
		if (!$r) return false;
		$pub = $publication ?: $article->getCurrentPublication();
		$hasAbstract = $pub && trim(strip_tags((string) $pub->getLocalizedData('abstract'))) !== '';
		require_once(__DIR__ . '/classes/CheesaArticleMeta.inc.php');
		$r = CheesaArticleMeta::stripFrontMatter($r, $hasAbstract);
		$this->addAssets($request, false);   // gaya isi (gambar, tabel, rumus); tata letak halaman milik tema
		// Isi teks lengkap untuk templates/frontend/pages/article.tpl milik tema CHEESA.
		// Tema lain: bagian "Full Text" lama lewat Templates::Article::Main (lihat onArticleMain).
		$tm->assign([
			'ftContent' => $r['html'],
			'ftToc' => $r['toc'],
			'ftHasTex' => !empty($r['hasTex']),
			'ftRefs' => (int) ($r['refs'] ?? 0),
		]);
		$this->ftReady = $r;
		return false;
	}
	/**
	 * Tata letak halaman artikel kini milik tema CHEESA (templates/frontend/pages/article.tpl).
	 * Hook ini hanya membersihkan cache template sekali setelah pembaruan, supaya hasil kompilasi lama tidak terpakai.
	 */
	public function onDisplay($hookName, $args) {
		if (($args[1] ?? '') === 'frontend/pages/article.tpl') $this->clearOldCompiled($args[0]);
		return false;
	}
	/**
	 * Versi 1.5.x mengganti template halaman artikel dari plugin; sekarang tema yang menyediakannya.
	 * Bersihkan cache template sekali saja supaya tidak ada hasil kompilasi lama yang tertukar.
	 */
	private function clearOldCompiled($tm) {
		try {
			$ctx = Application::get()->getRequest()->getContext();
			$cid = $ctx ? (int) $ctx->getId() : 0;
			if ($this->getSetting($cid, 'tplCacheFix') === '1.6.0') return;
			if (method_exists($tm, 'clearTemplateCache')) $tm->clearTemplateCache();
			elseif (method_exists($tm, 'clearCompiledTemplate')) $tm->clearCompiledTemplate();
			$this->updateSetting($cid, 'tplCacheFix', '1.6.0');
		} catch (\Throwable $e) { error_log('cheesaFullText cache: ' . $e->getMessage()); }
	}

	/** Isi bagian "Full Text" di kolom utama halaman artikel. */
	public function onArticleMain($hookName, $params) {
		$smarty = $params[1];
		$output =& $params[2];
		if ($smarty->getTemplateVars('cfaLayout')) return false;   // tema CHEESA sudah menampilkan teks lengkap di halaman artikel
		if ($smarty->getTemplateVars('hasAccess') === false) return false;    // berlangganan/berbayar: ikuti aturan akses OJS
		$article = $smarty->getTemplateVars('article');
		$publication = $smarty->getTemplateVars('publication');
		if (!$article || !$publication) return false;
		$request = Application::get()->getRequest();
		$r = $this->ftReady;
		if (!$r) {
			$galley = $this->xmlGalley($publication);
			if ($galley) $r = $this->render($request, $article, $galley);
			else {
				$cid = $request->getContext() ? (int) $request->getContext()->getId() : 0;
				if ($cid && $this->genActive($cid, $article->getId())) $r = $this->renderGenerated($request, $cid, $article->getId());
			}
		}
		if (!$r) return false;
		// tema lain: bagian Full Text di halaman artikel tema (fulltext.js mengeluarkannya dari tab tema)
		$js = $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/fulltext.js' . (preg_match('#<release>\s*([0-9.]+)#', (string) @file_get_contents(__DIR__ . '/version.xml'), $vm) ? '?v=' . $vm[1] : '');
		$output .= '<section class="item fulltext cft-inline" id="cft-fulltext" data-cft-inline="1"><h2 class="label cft-inline-h">Full Text</h2>'
			. $this->wrap($r, null) . '</section><script src="' . htmlspecialchars($js, ENT_QUOTES, 'UTF-8') . '" defer></script>';
		return false;
	}
	/** Tombol galley XML: tampilkan halaman baca, bukan mengunduh berkas XML. */
	public function onGalleyView($hookName, $args) {
		$request = $args[0];
		$issue = $args[1];
		$galley = $args[2];
		$article = $args[3];
		$publication = $args[4] ?? null;
		if (!$galley || !$this->isXmlGalley($galley) || $request->getUserVar('download')) return false;
		$r = $this->render($request, $article, $galley);
		if (!$r) return false;   // XML tidak bisa dibaca: biarkan OJS mengunduh berkasnya
		$this->addAssets($request);
		$tm = TemplateManager::getManager($request);
		$downloadUrl = $request->url(null, 'article', 'download', [$article->getBestId(), $galley->getBestGalleyId()]);
		$pub = $publication ?: $article->getCurrentPublication();
		$authors = [];
		foreach ((array) $pub->getData('authors') as $a) $authors[] = $a->getFullName();
		$tm->assign([
			'cftAuthors' => implode(', ', $authors),
			'cftArticle' => $article,
			'cftPublication' => $publication ?: $article->getCurrentPublication(),
			'cftIssue' => $issue,
			'cftHtml' => $this->wrap($r, null),
			'cftBackUrl' => $request->url(null, 'article', 'view', [$article->getBestId()]),
			'cftDownloadUrl' => $downloadUrl,
			'cftPdfUrl' => $this->pdfUrl($request, $article, $publication ?: $article->getCurrentPublication()),
		]);
		$tm->display($this->getTemplateResource('galley.tpl'));
		return true;
	}

	/* ---------------- konversi + cache ---------------- */

	/** @return array|null hasil CheesaJats::convert */
	private function render($request, $article, $galley) {
		$file = $galley->getFile();
		if (!$file) return null;
		$dir = rtrim(Config::getVar('files', 'files_dir'), '/\\') . '/cheesaFullText/cache';
		$key = (int) $file->getId() . '-' . md5(implode('|', [$file->getData('path'), $file->getData('updatedAt'), $galley->getId(), $article->getBestId(), CheesaJats::VERSION, $request->getBaseUrl()]));
		$cacheFile = $dir . '/' . $key . '.json';
		if (is_file($cacheFile)) {
			$c = json_decode((string) @file_get_contents($cacheFile), true);
			if (is_array($c) && isset($c['html'])) return $c;
		}
		try {
			$xml = Services::get('file')->fs->read($file->getData('path'));
		} catch (\Throwable $e) {
			error_log('cheesaFullText: ' . $e->getMessage());
			return null;
		}
		$images = $this->dependentFiles($article, $file);
		$conv = new CheesaJats();
		$conv->imageResolver = function ($href) use ($images, $request, $article, $galley) {
			$name = strtolower(basename(str_replace('\\', '/', $href)));
			$stem = preg_replace('/\.[a-z0-9]+$/', '', $name);
			$id = $images[$name] ?? $images['~' . $stem] ?? null;
			return $id ? $request->url(null, 'article', 'download', [$article->getBestId(), $galley->getBestGalleyId(), $id]) : null;
		};
		$r = $conv->convert($xml);
		if (!$r) return null;
		if (!is_dir($dir)) @mkdir($dir, 0775, true);
		foreach (glob($dir . '/' . (int) $file->getId() . '-*.json') ?: [] as $old) @unlink($old);   // buang versi lama
		@file_put_contents($cacheFile, json_encode($r));
		return $r;
	}

	/** Berkas pendukung galley (gambar): nama berkas => id */
	private function dependentFiles($article, $file) {
		import('lib.pkp.classes.submission.SubmissionFile');
		$map = [];
		try {
			$files = Services::get('submissionFile')->getMany([
				'submissionIds' => [$article->getId()],
				'assocTypes' => [ASSOC_TYPE_SUBMISSION_FILE],
				'assocIds' => [$file->getId()],
				'fileStages' => [SUBMISSION_FILE_DEPENDENT],
				'includeDependentFiles' => true,
			]);
			foreach ($files as $f) {
				foreach ([$f->getLocalizedData('name'), basename((string) $f->getData('path'))] as $n) {
					$n = strtolower(trim((string) $n));
					if ($n === '') continue;
					$map[$n] = $f->getId();
					$map['~' . preg_replace('/\.[a-z0-9]+$/', '', $n)] = $f->getId();
				}
			}
		} catch (\Throwable $e) {
			error_log('cheesaFullText dependent files: ' . $e->getMessage());
		}
		return $map;
	}

	/* ---------------- tampilan ---------------- */

	private function wrap(array $r, $readUrl) {
		$toc = '';
		foreach ($r['toc'] as $t) {
			$toc .= '<li class="cft-toc-l' . (int) $t[2] . '"><a href="#' . htmlspecialchars($t[0], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($t[1], ENT_QUOTES, 'UTF-8') . '</a></li>';
		}
		$stats = [];
		if ($r['figures']) $stats[] = $r['figures'] . ' figure' . ($r['figures'] > 1 ? 's' : '');
		if ($r['tables']) $stats[] = $r['tables'] . ' table' . ($r['tables'] > 1 ? 's' : '');
		if ($r['refs']) $stats[] = $r['refs'] . ' reference' . ($r['refs'] > 1 ? 's' : '');
		$tools = '<div class="cft-tools">'
			. ($stats ? '<span class="cft-stats">' . htmlspecialchars(implode(' · ', $stats), ENT_QUOTES, 'UTF-8') . '</span>' : '')
			. '<span class="cft-tools-r"><button type="button" class="cft-size" data-cft-size="-1" aria-label="Smaller text">A−</button><button type="button" class="cft-size" data-cft-size="1" aria-label="Larger text">A+</button>'
			. ($readUrl ? '<a class="cft-open" href="' . htmlspecialchars($readUrl, ENT_QUOTES, 'UTF-8') . '">Open reading view ↗</a>' : '')
			. '</span></div>';
		return '<div class="cft"' . ($r['hasTex'] ? ' data-cft-tex="1"' : '') . '>' . $tools
			. ($toc ? '<nav class="cft-toc" aria-label="Contents"><p class="cft-toc-h">Contents</p><ol>' . $toc . '</ol></nav>' : '')
			. '<div class="cft-text">' . $r['html'] . '</div></div>';
	}

	private function addAssets($request, $withJs = true) {
		$tm = TemplateManager::getManager($request);
		$base = $request->getBaseUrl() . '/' . $this->getPluginPath();
		$tm->addStyleSheet('cheesaFullText', $base . '/css/fulltext.css' . (preg_match('#<release>\\s*([0-9.]+)#', (string) @file_get_contents(__DIR__ . '/version.xml'), $vm) ? '?v=' . $vm[1] : ''), ['contexts' => 'frontend', 'priority' => defined('STYLE_SEQUENCE_LAST') ? STYLE_SEQUENCE_LAST : 15]);
		if ($withJs) $tm->addJavaScript('cheesaFullText', $base . '/js/fulltext.js' . (preg_match('#<release>\\s*([0-9.]+)#', (string) @file_get_contents(__DIR__ . '/version.xml'), $vm) ? '?v=' . $vm[1] : ''), ['contexts' => 'frontend', 'priority' => defined('STYLE_SEQUENCE_LAST') ? STYLE_SEQUENCE_LAST : 15]);
	}

	/**
	 * Sisipkan tombol "Read Full Text" di sidebar artikel, tepat di bawah tombol Download PDF.
	 * Memakai JS karena tema jurnal ini kustom (tidak selalu memanggil hook template sidebar).
	 */
	private function injectSidebarButton($request, $url) {
		$tm = TemplateManager::getManager($request);
		$u = htmlspecialchars($url, ENT_QUOTES);
		$js = '<script>(function(){'
			. 'var URL=' . json_encode($url) . ';'
			. 'function findPdf(){var as=document.querySelectorAll("a");for(var i=0;i<as.length;i++){var a=as[i];var t=(a.textContent||"").replace(/\s+/g," ").trim().toLowerCase();if(t.indexOf("download pdf")>-1)return a;}'
			. 'for(var j=0;j<as.length;j++){var b=as[j];var tb=(b.textContent||"").toLowerCase();if(tb.indexOf("pdf")>-1&&/\/article\/view\//.test(b.href||""))return b;}return null;}'
			. 'function ins(){if(document.getElementById("cft-sidebar-btn"))return true;var pdf=findPdf();if(!pdf)return false;'
			. 'var btn=document.createElement("a");btn.id="cft-sidebar-btn";btn.href=URL;btn.setAttribute("data-cft","1");'
			. 'btn.innerHTML=\'<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false" style="flex:none;vertical-align:-3px"><path fill="currentColor" fill-rule="evenodd" d="M12 6.5C10.3 5.3 7.9 4.7 3 5v13c4.9-.3 7.3.3 9 1.5 1.7-1.2 4.1-1.8 9-1.5V5c-4.9-.3-7.3.3-9 1.5zM11 17.1c-1.6-.7-3.6-1.1-6-1.1V7c2.6 0 4.6.5 6 1.3v8.8zM19 16c-2.4 0-4.4.4-6 1.1V8.3c1.4-.8 3.4-1.3 6-1.3v9z"/></svg><span>Read Full Text</span>\';'
			. 'if(pdf.className)btn.className=pdf.className;'
			. 'var cs=getComputedStyle(pdf);btn.style.marginTop=cs.marginTop||"8px";'
			. 'var disp=pdf.style.display||cs.display;btn.style.display=(disp==="inline"||disp==="inline-block")?"flex":(disp.indexOf("flex")>-1?disp:"flex");'
			. 'btn.style.alignItems="center";btn.style.justifyContent="center";btn.style.textAlign="center";btn.style.gap=(cs.gap&&cs.gap!=="normal")?cs.gap:"8px";'
			. 'if(cs.width&&disp.indexOf("inline")===-1)btn.style.width="100%";'
			. 'if(!document.getElementById("cft-sidebar-css")){var st=document.createElement("style");st.id="cft-sidebar-css";'
			. 'st.textContent="#cft-sidebar-btn::before,#cft-sidebar-btn::after{content:none!important;display:none!important}#cft-sidebar-btn{box-sizing:border-box}";document.head.appendChild(st);}'
			. 'var ref=pdf;if(pdf.parentNode&&pdf.parentNode.children.length===1&&pdf.parentNode!==document.body){ref=pdf.parentNode;}'
			. 'var holder=ref.parentNode;if(!holder)return true;'
			. 'if(ref===pdf.parentNode){var wrap=ref.cloneNode(false);wrap.removeAttribute("id");wrap.appendChild(btn);holder.insertBefore(wrap,ref.nextSibling);}'
			. 'else{holder.insertBefore(btn,ref.nextSibling);}return true;}'
			. 'function run(){if(ins())return;var n=0,t=setInterval(function(){n++;if(ins()||n>20)clearInterval(t);},300);}'
			. 'if(document.readyState!=="loading")run();else document.addEventListener("DOMContentLoaded",run);'
			. '})();</script>';
		$tm->addHeader('cheesaFtSidebarBtn', $js, ['contexts' => 'frontend']);
	}

	/**
	 * Tombol "Full Text" di sebelah "Download PDF" pada kartu artikel (daftar isi terbitan, beranda, arsip, pencarian).
	 * Daftar artikel yang full text-nya aktif dikirim sekali sebagai data kecil di header, jadi tidak ada unduhan tambahan.
	 */
	public function addCardButtons($hookName, $args) {
		static $done = false;
		if ($done) return false;
		try {
			$request = Application::get()->getRequest();
			$context = $request->getContext();
			if (!$context || $request->getRequestedPage() === self::GEN_PAGE) return false;
			$cid = (int) $context->getId();
			$ids = [];
			foreach ($this->genMap($cid) as $sid => $rec) if (!empty($rec['active'])) $ids[] = (int) $sid;
			if (!$ids) return false;
			$done = true;
			$map = [];
			foreach ($ids as $sid) $map[(string) $sid] = $this->genPageUrl($request, 'read', [$sid]);
			// artikel yang memakai URL path khusus (mis. /article/view/judul-artikel)
			try {
				$rows = \Illuminate\Database\Capsule\Manager::table('publications')->whereIn('submission_id', $ids)
					->whereNotNull('url_path')->where('url_path', '!=', '')->get(['submission_id', 'url_path']);
				foreach ($rows as $r) $map[(string) $r->url_path] = $map[(string) $r->submission_id];
			} catch (\Throwable $e) {}

			$js = '<style>.galleys_links .obj_galley_link.cft-card-ft::before{content:none!important;display:none!important}'
				. '.galleys_links .obj_galley_link.cft-card-ft{display:inline-flex;align-items:center;gap:6px}'
				. '.galleys_links .obj_galley_link.cft-card-ft svg{width:14px;height:14px;flex:none}'
				. '.galleys_links:has(.cft-card-ft){display:flex;flex-wrap:wrap;gap:8px}.galleys_links:has(.cft-card-ft) li{margin:0}</style>'
				. '<script>(function(){var M=' . json_encode($map, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';'
				. 'var I=\'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" fill-rule="evenodd" d="M12 6.5C10.3 5.3 7.9 4.7 3 5v13c4.9-.3 7.3.3 9 1.5 1.7-1.2 4.1-1.8 9-1.5V5c-4.9-.3-7.3.3-9 1.5zM11 17.1c-1.6-.7-3.6-1.1-6-1.1V7c2.6 0 4.6.5 6 1.3v8.8zM19 16c-2.4 0-4.4.4-6 1.1V8.3c1.4-.8 3.4-1.3 6-1.3v9z"/></svg>\';'
				. 'function run(){var cs=document.querySelectorAll(".obj_article_summary");for(var i=0;i<cs.length;i++){var c=cs[i];if(c.querySelector(".cft-card-ft"))continue;'
				. 'var t=c.querySelector(".title a");if(!t)continue;var m=(t.getAttribute("href")||"").match(/\/article\/view\/([^\/?#]+)/);if(!m)continue;'
				. 'var u=M[decodeURIComponent(m[1])];if(!u)continue;var ul=c.querySelector(".galleys_links");'
				. 'if(!ul){ul=document.createElement("ul");ul.className="galleys_links";c.appendChild(ul);}'
				. 'var li=document.createElement("li"),a=document.createElement("a");a.className="obj_galley_link cft-card-ft";a.href=u;'
				. 'a.innerHTML=I+"<span>Full Text</span>";if(t.id)a.setAttribute("aria-describedby",t.id);li.appendChild(a);ul.appendChild(li);}}'
				. 'if(document.readyState!=="loading")run();else document.addEventListener("DOMContentLoaded",run);'
				. 'window.addEventListener("load",function(){setTimeout(run,300);});'
				. '})();</script>';
			TemplateManager::getManager($request)->addHeader('cheesaFtCardButtons', $js, ['contexts' => 'frontend']);
		} catch (\Throwable $e) { error_log('cheesaFullText card buttons: ' . $e->getMessage()); }
		return false;
	}

	private function pdfUrl($request, $article, $publication) {
		foreach ((array) $publication->getData('galleys') as $g) {
			$f = $g->getFile();
			if ($f && $f->getData('mimetype') === 'application/pdf') return $request->url(null, 'article', 'view', [$article->getBestId(), $g->getBestGalleyId()]);
		}
		return null;
	}

	/* ---------------- galley XML ---------------- */

	private function xmlGalley($publication) {
		foreach ((array) $publication->getData('galleys') as $g) if ($this->isXmlGalley($g)) return $g;
		return null;
	}

	private function isXmlGalley($galley) {
		if (!$galley || $galley->getRemoteURL()) return false;
		$f = $galley->getFile();
		if (!$f) return false;
		if (in_array((string) $f->getData('mimetype'), self::XML_TYPES, true)) return true;
		return (bool) preg_match('/\.xml$/i', (string) $f->getData('path')) || strtolower(trim((string) $galley->getLabel())) === 'xml';
	}
}
