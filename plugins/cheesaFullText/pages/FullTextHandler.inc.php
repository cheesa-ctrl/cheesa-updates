<?php

/**
 * @file plugins/generic/cheesaFullText/pages/FullTextHandler.inc.php
 *
 * /index.php/<jurnal>/cheesafulltext
 *   manage     : pengelola — buat XML dari DOCX, aktifkan, pratinjau, hapus (perlu login)
 *   generate   : POST unggah DOCX -> JATS XML
 *   toggle     : POST aktif/nonaktif
 *   delete     : POST hapus XML hasil konversi
 *   layout, layoutcheck, layoutref, layoutrefdelete, layoutmake, layoutfile, layoutdelete : layout artikel (lihat LayoutPages)
 *   read/<id>  : halaman baca publik (teks lengkap dari XML hasil konversi)
 */

import('classes.handler.Handler');
require_once(dirname(__DIR__) . '/classes/DocxToJats.inc.php');
require_once(dirname(__DIR__) . '/classes/CheesaArticleMeta.inc.php');
require_once(__DIR__ . '/LayoutPages.inc.php');

use Illuminate\Database\Capsule\Manager as Capsule;

class FullTextHandler extends Handler {

	use LayoutPages;

	/** @var CheesaFullTextPlugin */
	public static $plugin;

	const PER_PAGE = 25;

	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment([ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR], ['manage', 'generate', 'toggle', 'delete']);
		$this->addRoleAssignment([ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER], ['layout', 'layoutcheck', 'layoutref', 'layoutrefdelete', 'layoutmake', 'layoutfile', 'layoutdelete']);
	}

	public function authorize($request, &$args, $roleAssignments) {
		if ($request->getRequestedOp() === 'read') return true; // publik
		import('lib.pkp.classes.security.authorization.ContextAccessPolicy');
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	private function cid($request) { $c = $request->getContext(); return $c ? (int) $c->getId() : 0; }

	private function titleOf($sid, $primary) {
		$rows = Capsule::table('submissions as s')
			->join('publication_settings as ps', 'ps.publication_id', '=', 's.current_publication_id')
			->where('s.submission_id', (int) $sid)->where('ps.setting_name', 'title')
			->get(['ps.locale', 'ps.setting_value']);
		$t = '';
		foreach ($rows as $r) { if ($t === '' || $r->locale === $primary) $t = (string) $r->setting_value; }
		return $t !== '' ? $t : ('Article #' . (int) $sid);
	}

	private function submissionExists($cid, $sid) {
		return Capsule::table('submissions')->where('context_id', $cid)->where('submission_id', (int) $sid)->exists();
	}

	/* ------------------------------------------------------------------ pengelola */

	public function manage($args, $request) {
		$plugin = self::$plugin;
		if (!$plugin->canManage($request)) return $request->redirectUrl($request->getIndexUrl());
		$tm = TemplateManager::getManager($request);
		$this->setupTemplate($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$primary = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();

		$map = $plugin->genMap($cid);
		$rows = [];
		foreach ($map as $sid => $rec) {
			$rows[] = [
				'id' => (int) $sid,
				'title' => $this->titleOf($sid, $primary),
				'active' => !empty($rec['active']),
				'created' => !empty($rec['created']) ? date('Y-m-d H:i', (int) $rec['created']) : '',
				'readUrl' => $plugin->genPageUrl($request, 'read', [(int) $sid]),
				'previewUrl' => $plugin->genPageUrl($request, 'read', [(int) $sid], ['preview' => 1]),
			];
		}
		usort($rows, function ($a, $b) { return $b['id'] - $a['id']; });

		$tm->assign($this->managerLinks($request));
		$tm->assign([
			'ftJournal' => $context ? $context->getLocalizedName() : '',
			'ftRows' => $rows,
			'ftGenerateUrl' => $plugin->genPageUrl($request, 'generate'),
			'ftToggleUrl' => $plugin->genPageUrl($request, 'toggle'),
			'ftDeleteUrl' => $plugin->genPageUrl($request, 'delete'),
			'ftFlash' => $this->popFlash($request),
		]);
		return $tm->display($plugin->getTemplateResource('manage.tpl'));
	}

	public function generate($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Invalid request.');
			if (!$plugin->canManage($request)) throw new Exception('Not authorized.');
			$sid = (int) $request->getUserVar('submissionId');
			if (!$sid || !$this->submissionExists($cid, $sid)) throw new Exception('Article ID not found in this journal.');
			if (empty($_FILES['docx']) || !is_uploaded_file($_FILES['docx']['tmp_name'] ?? '')) throw new Exception('Please choose a .docx file.');
			$ext = strtolower(pathinfo((string) $_FILES['docx']['name'], PATHINFO_EXTENSION));
			if ($ext !== 'docx') throw new Exception('File must be .docx (save .doc as .docx first).');

			$conv = new DocxToJats();
			$res = $conv->convert($_FILES['docx']['tmp_name']);
			if (!$res || trim((string) $res['xml']) === '') throw new Exception('Could not read the DOCX. Make sure it is a valid .docx.');

			$images = $plugin->storeGenerated($cid, $sid, $res['xml'], $res['images']);
			$prev = $plugin->genRecord($cid, $sid);
			$plugin->setGenRecord($cid, $sid, [
				'active' => $prev ? !empty($prev['active']) : false, // pertahankan status aktif bila regenerasi
				'created' => time(),
				'title' => (string) $res['title'],
				'images' => $images,
			]);
			$ok = 'XML generated for article #' . $sid . ' (' . count($images) . ' image(s)). Preview it, then Activate to show it publicly.';
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$this->flash($request, $ok, $err);
		return $request->redirectUrl($plugin->genPageUrl($request, 'manage'));
	}

	public function toggle($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Invalid request.');
			if (!$plugin->canManage($request)) throw new Exception('Not authorized.');
			$sid = (int) $request->getUserVar('submissionId');
			$rec = $plugin->genRecord($cid, $sid);
			if (!$rec) throw new Exception('No generated XML for this article.');
			$rec['active'] = empty($rec['active']);
			$plugin->setGenRecord($cid, $sid, $rec);
			$ok = 'Article #' . $sid . ' full text is now ' . ($rec['active'] ? 'ACTIVE (public).' : 'inactive.');
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$this->flash($request, $ok, $err);
		return $request->redirectUrl($plugin->genPageUrl($request, 'manage'));
	}

	public function delete($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Invalid request.');
			if (!$plugin->canManage($request)) throw new Exception('Not authorized.');
			$sid = (int) $request->getUserVar('submissionId');
			$plugin->deleteGenerated($cid, $sid);
			$ok = 'Generated full text for article #' . $sid . ' deleted.';
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$this->flash($request, $ok, $err);
		return $request->redirectUrl($plugin->genPageUrl($request, 'manage'));
	}

	/* ------------------------------------------------------------------ halaman baca publik */

	public function read($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$primary = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();
		$sid = (int) (isset($args[0]) ? $args[0] : $request->getUserVar('s'));

		$active = $sid ? $plugin->genActive($cid, $sid) : false;
		$preview = $request->getUserVar('preview') && $plugin->canManage($request);
		// teks lengkap kini tampil di halaman artikel; tautan lama /read/<id> diarahkan ke sana
		if ($active && !$preview && $this->submissionExists($cid, $sid)) {
			return $request->redirectUrl($request->getDispatcher()->url($request, ROUTE_PAGE, null, 'article', 'view', [$sid]) . '#cft-fulltext');
		}
		$r = ($active || $preview) ? $plugin->renderGenerated($request, $cid, $sid) : null;

		if (!$r) {
			$tm->assign(['ftNotFound' => true, 'ftJournal' => $context ? $context->getLocalizedName() : '', 'ftBaseUrl' => $request->getBaseUrl()]);
			return $tm->display($plugin->getTemplateResource('read.tpl'));
		}
		$articleUrl = $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'article', 'view', [$sid]);
		$meta = $context ? CheesaArticleMeta::build($request, $context, $sid) : null;
		if ($meta) {
			// identitas naskah (judul, penulis, afiliasi, kata kunci) sudah tampil dari metadata OJS
			$r = CheesaArticleMeta::stripFrontMatter($r, !empty($meta['abstract']));
			$articleUrl = $meta['articleUrl'];
		}
		$stats = [];
		if (!empty($r['figures'])) $stats[] = $r['figures'] . ' figure' . ($r['figures'] > 1 ? 's' : '');
		if (!empty($r['tables'])) $stats[] = $r['tables'] . ' table' . ($r['tables'] > 1 ? 's' : '');
		if (!empty($r['refs'])) $stats[] = $r['refs'] . ' reference' . ($r['refs'] > 1 ? 's' : '');
		$pluginBase = $request->getBaseUrl() . '/' . $plugin->getPluginPath();
		$tm->assign([
			'ftJournal' => $context ? $context->getLocalizedName() : '',
			'ftTitle' => $this->titleOf($sid, $primary),
			'ftContent' => $r['html'],
			'ftToc' => $r['toc'],
			'ftHasTex' => !empty($r['hasTex']),
			'ftStats' => implode(' · ', $stats),
			'ftCssUrl' => $pluginBase . '/css/fulltext.css',
			'ftArticleUrl' => $articleUrl,
			'ftBaseUrl' => $request->getBaseUrl(),
			'ftPreview' => $preview && !$active,
			'ftM' => $meta,
			'ftMetaJson' => CheesaArticleMeta::json($meta),
		]);
		return $tm->display($plugin->getTemplateResource('read.tpl'));
	}

	/* ------------------------------------------------------------------ umum */

	private function flash($request, $ok, $err) { $request->getSession()->setSessionVar('cheesaFtFlash', json_encode(['ok' => $ok, 'err' => $err])); }
	private function popFlash($request) {
		$s = $request->getSession(); $f = (string) $s->getSessionVar('cheesaFtFlash'); $s->unsetSessionVar('cheesaFtFlash');
		return $f ? json_decode($f, true) : null;
	}
	public function setupTemplate($request) { parent::setupTemplate($request); }
}
