<?php

/**
 * @file plugins/generic/cheesaFullText/pages/LayoutPages.inc.php
 *
 * Halaman "Article Layout" (pengelola jurnal):
 *   layout          : daftar berkas referensi, formulir layout, dan hasil
 *   layoutref       : POST unggah berkas referensi
 *   layoutcheck/<k> : periksa/koreksi peran paragraf yang dikenali di referensi (GET dan POST)
 *   layoutrefdelete : POST hapus referensi
 *   layoutmake      : POST buat layout artikel
 *   layoutfile/<id> : unduh hasil (.docx)
 *   layoutdelete    : POST hapus hasil
 */

require_once(dirname(__DIR__) . '/classes/DocxLayout.inc.php');

trait LayoutPages {

	private function managerLinks($request) {
		$plugin = self::$plugin;
		return [
			'ftManageUrl' => $plugin->genPageUrl($request, 'manage'),
			'ftLayoutUrl' => $plugin->genPageUrl($request, 'layout'),
			'ftDashUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'submissions'),
			'ftCssUrl' => $request->getBaseUrl() . '/' . $plugin->getPluginPath() . '/css/manage.css?v=' . (string) @filemtime(dirname(__DIR__) . '/css/manage.css'),
		];
	}

	private function refFile($cid, $key) { return self::$plugin->layoutDir($cid) . '/ref-' . preg_replace('/[^a-z0-9]/', '', (string) $key) . '.docx'; }
	private function outFile($cid, $sid) { return self::$plugin->layoutDir($cid) . '/article-' . (int) $sid . '.docx'; }

	public function layout($args, $request) {
		$plugin = self::$plugin;
		if (!$plugin->canManage($request)) return $request->redirectUrl($request->getIndexUrl());
		$tm = TemplateManager::getManager($request);
		$this->setupTemplate($request);
		$cid = $this->cid($request); $context = $request->getContext(); $primary = $context->getPrimaryLocale();
		$refs = []; $names = [];
		foreach ($plugin->layoutData($cid, 'layoutRefs') as $k => $r) {
			$names[$k] = $r['name'];
			$refs[] = ['key' => $k, 'name' => $r['name'], 'page' => $r['page'] ?? '', 'missing' => $r['missing'] ?? '', 'created' => date('Y-m-d H:i', (int) $r['created']), 'checkUrl' => $plugin->genPageUrl($request, 'layoutcheck', [$k])];
		}
		$rows = [];
		foreach ($plugin->layoutData($cid, 'layouts') as $sid => $r) {
			$rows[] = ['id' => (int) $sid, 'title' => html_entity_decode(strip_tags($this->titleOf($sid, $primary)), ENT_QUOTES, 'UTF-8'), 'created' => date('Y-m-d H:i', (int) $r['created']), 'time' => (int) $r['created'], 'ref' => $r['refName'] ?? '', 'source' => $r['source'] ?? '',
				'stats' => $r['stats'] ?? [], 'filled' => implode(', ', $r['filled'] ?? []), 'warnings' => $r['warnings'] ?? [], 'fileUrl' => $plugin->genPageUrl($request, 'layoutfile', [(int) $sid])];
		}
		usort($rows, function ($a, $b) { return $b['time'] - $a['time']; });
		$tm->assign($this->managerLinks($request));
		$tm->assign([
			'ftJournal' => $context->getLocalizedName(), 'ftRefs' => $refs, 'ftRows' => $rows, 'ftFlash' => $this->popFlash($request),
			'ftRefUrl' => $plugin->genPageUrl($request, 'layoutref'), 'ftRefDeleteUrl' => $plugin->genPageUrl($request, 'layoutrefdelete'),
			'ftMakeUrl' => $plugin->genPageUrl($request, 'layoutmake'), 'ftDeleteUrl' => $plugin->genPageUrl($request, 'layoutdelete'),
		]);
		return $tm->display($plugin->getTemplateResource('layout.tpl'));
	}

	/** jalankan aksi POST: cek CSRF & izin, lalu kembali ke halaman layout dengan pesan */
	private function layoutAction($request, $fn, $backTo = ['layout', null]) {
		$ok = ''; $err = '';
		try {
			if (!$request->isPost() || !$request->checkCSRF()) throw new Exception('Invalid request. Please reload the page and try again.');
			if (!self::$plugin->canManage($request)) throw new Exception('Not authorized.');
			$ok = $fn($this->cid($request));
		} catch (\Throwable $e) { $err = $e->getMessage(); error_log('cheesaFullText layout: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); }
		$this->flash($request, $ok, $err);
		return $request->redirectUrl(self::$plugin->genPageUrl($request, $backTo[0], $backTo[1]));
	}

	/** berkas .docx dari formulir; null bila tidak ada yang dipilih */
	private function uploadedDocx($field, $what, $exts) {
		$f = $_FILES[$field] ?? null;
		if (!$f || (int) $f['error'] === UPLOAD_ERR_NO_FILE) return null;
		if (in_array((int) $f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new Exception('The ' . $what . ' is larger than this server allows (' . ini_get('upload_max_filesize') . ').');
		if ((int) $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new Exception('The ' . $what . ' could not be uploaded. Please try again.');
		if (!in_array(strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)), $exts, true)) throw new Exception('The ' . $what . ' must be a Word file (.docx). For .doc or PDF, open it in Word and save it as .docx first.');
		return $f;
	}

	private function missingRoles(array $a) {
		if ($a['tokens']) return '';
		$m = []; foreach (['title', 'authors', 'abstract', 'h1', 'body', 'refhead'] as $k) if (!isset($a['roles'][$k])) $m[] = DocxLayout::ROLES[$k];
		return implode(', ', $m);
	}

	public function layoutref($args, $request) {
		return $this->layoutAction($request, function ($cid) use ($request) {
			$f = $this->uploadedDocx('reference', 'reference file', ['docx', 'dotx']);
			if (!$f) throw new Exception('Please choose a reference file (.docx).');
			$l = new DocxLayout(); $a = $l->analyze($f['tmp_name']);
			$key = bin2hex(random_bytes(6));
			if (!@move_uploaded_file($f['tmp_name'], $this->refFile($cid, $key))) throw new Exception('The reference file could not be saved in files_dir.');
			$name = trim((string) $request->getUserVar('name')) ?: pathinfo((string) $f['name'], PATHINFO_FILENAME);
			$miss = $this->missingRoles($a);
			self::$plugin->setLayoutData($cid, 'layoutRefs', $key, ['name' => mb_substr($name, 0, 120), 'created' => time(), 'page' => $a['page'], 'missing' => $miss, 'override' => []]);
			return 'Reference "' . $name . '" saved (' . $a['page'] . ').' . ($miss !== '' ? ' Not recognised: ' . $miss . '. Click Check to set them.' : ' All main parts were recognised. Click Check if you want to review them.');
		});
	}

	private function refRecord($cid, $key) {
		$all = self::$plugin->layoutData($cid, 'layoutRefs'); $r = $all[(string) $key] ?? null;
		if (!$r || !is_file($this->refFile($cid, $key))) throw new Exception('Reference file not found.');
		return $r;
	}

	public function layoutcheck($args, $request) {
		$plugin = self::$plugin; $key = (string) ($args[0] ?? '');
		if ($request->isPost()) return $this->layoutAction($request, function ($cid) use ($request, $key) {
			$r = $this->refRecord($cid, $key);
			$l = new DocxLayout(); $auto = $l->analyze($this->refFile($cid, $key)); $in = (array) $request->getUserVar('roles'); $ov = [];
			foreach (DocxLayout::ROLES as $k => $n) { $v = isset($in[$k]) ? (int) $in[$k] : -1; if ($v !== (int) ($auto['roles'][$k] ?? -1)) $ov[$k] = $v; }
			$l = new DocxLayout(); $a = $l->analyze($this->refFile($cid, $key), $ov);
			$r['override'] = $ov; $r['page'] = $a['page']; $r['missing'] = $this->missingRoles($a);
			self::$plugin->setLayoutData($cid, 'layoutRefs', $key, $r);
			return 'Reference "' . $r['name'] . '" updated.';
		});
		if (!$plugin->canManage($request)) return $request->redirectUrl($request->getIndexUrl());
		$tm = TemplateManager::getManager($request); $this->setupTemplate($request); $cid = $this->cid($request);
		try {
			$r = $this->refRecord($cid, $key);
			$l = new DocxLayout(); $a = $l->analyze($this->refFile($cid, $key), $r['override'] ?? []);
		} catch (\Throwable $e) { $this->flash($request, '', $e->getMessage()); return $request->redirectUrl($plugin->genPageUrl($request, 'layout')); }
		$roles = []; foreach (DocxLayout::ROLES as $k => $n) $roles[] = ['key' => $k, 'name' => $n, 'value' => $a['roles'][$k] ?? -1];
		$tm->assign($this->managerLinks($request));
		$tm->assign(['ftJournal' => $request->getContext()->getLocalizedName(), 'ftRef' => $r, 'ftPage' => $a['page'], 'ftRoles' => $roles, 'ftTokens' => implode(', ', $a['tokens']), 'ftWarnings' => $a['warnings'],
			'ftParasJson' => json_encode($a['paras'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE), 'ftSaveUrl' => $plugin->genPageUrl($request, 'layoutcheck', [$key])]);
		return $tm->display($plugin->getTemplateResource('layoutcheck.tpl'));
	}

	public function layoutrefdelete($args, $request) {
		return $this->layoutAction($request, function ($cid) use ($request) {
			$key = (string) $request->getUserVar('ref'); $r = $this->refRecord($cid, $key);
			@unlink($this->refFile($cid, $key)); self::$plugin->setLayoutData($cid, 'layoutRefs', $key, null);
			return 'Reference "' . $r['name'] . '" deleted. Finished layouts are kept.';
		});
	}

	public function layoutmake($args, $request) {
		return $this->layoutAction($request, function ($cid) use ($request) {
			$sid = (int) $request->getUserVar('submissionId'); $key = (string) $request->getUserVar('ref');
			if (!$sid || !$this->submissionExists($cid, $sid)) throw new Exception('Article ID not found in this journal.');
			$r = $this->refRecord($cid, $key);
			@set_time_limit(180);
			$tmp = null; $f = $this->uploadedDocx('manuscript', 'manuscript', ['docx']);
			if ($f) { $path = $f['tmp_name']; $source = (string) $f['name']; }
			else list($path, $source) = $this->submissionDocx($sid, $tmp);
			$work = $this->outFile($cid, $sid) . '.tmp';
			try {
				$l = new DocxLayout(); $res = $l->build($this->refFile($cid, $key), $path, $this->layoutMeta($request, $sid), $work, $r['override'] ?? []);
				if (!@rename($work, $this->outFile($cid, $sid))) throw new Exception('The result could not be saved in files_dir.');
			} finally { if ($tmp) @unlink($tmp); if (is_file($work)) @unlink($work); }
			self::$plugin->setLayoutData($cid, 'layouts', $sid, ['created' => time(), 'refName' => $r['name'], 'source' => $source] + $res);
			$n = count($res['warnings']);
			return 'Layout for article #' . $sid . ' is ready. ' . ($n ? $n . ' thing' . ($n > 1 ? 's' : '') . ' to check, listed below.' : 'Nothing was flagged.');
		});
	}

	/** naskah .docx terbaru dari berkas OJS: Production Ready, lalu Copyedited, lalu Final Draft */
	private function submissionDocx($sid, &$tmp) {
		import('lib.pkp.classes.submission.SubmissionFile');
		$rank = [SUBMISSION_FILE_PRODUCTION_READY => 3, SUBMISSION_FILE_COPYEDIT => 2, SUBMISSION_FILE_FINAL => 1]; $best = null;
		foreach (Services::get('submissionFile')->getMany(['submissionIds' => [(int) $sid], 'fileStages' => array_keys($rank)]) as $f) {
			if (strtolower(pathinfo((string) $f->getData('path'), PATHINFO_EXTENSION)) !== 'docx') continue;
			$s = [$rank[(int) $f->getData('fileStage')], (string) $f->getData('updatedAt'), (int) $f->getId()];
			if (!$best || $s > $best[0]) $best = [$s, $f];
		}
		if (!$best) throw new Exception('No .docx manuscript was found in Production Ready, Copyedited or Final Draft files of article #' . (int) $sid . '. Choose a file in the form instead.');
		$tmp = tempnam(sys_get_temp_dir(), 'cft');
		file_put_contents($tmp, Services::get('file')->fs->read($best[1]->getData('path')));
		return [$tmp, (string) ($best[1]->getLocalizedData('name') ?: basename((string) $best[1]->getData('path')))];
	}

	/** metadata artikel untuk bagian depan, header, dan footer */
	private function layoutMeta($request, $sid) {
		$context = $request->getContext();
		$m = CheesaArticleMeta::build($request, $context, $sid);
		$pub = Services::get('submission')->get((int) $sid)->getCurrentPublication();
		if (!$m) throw new Exception('The metadata of article #' . (int) $sid . ' could not be read.');
		$iso = function ($s) { $t = $s ? strtotime((string) $s) : false; return $t ? date('Y-m-d', $t) : ''; };
		$out = ['title' => $m['titleHtml'], 'abstract' => $m['abstract'], 'keywords' => $m['keywords'], 'authors' => $m['authors'], 'affs' => $m['affs'], 'journal' => $m['journal'],
			'volume' => $m['volume'], 'number' => $m['number'], 'year' => $m['year'], 'pages' => $m['pages'], 'doi' => $m['doi'],
			'received' => $iso($m['received']), 'accepted' => $iso($m['accepted']), 'published' => $m['publishedIso'], 'titles' => [], 'abstracts' => [], 'keywordsBy' => []];
		if ($out['published'] === '' && $pub->getData('issueId') && ($issue = DAORegistry::getDAO('IssueDAO')->getById((int) $pub->getData('issueId')))) $out['published'] = $iso($issue->getDatePublished());
		foreach (['titles' => 'title', 'abstracts' => 'abstract', 'keywordsBy' => 'keywords'] as $to => $from) foreach ((array) $pub->getData($from) as $loc => $v) {
			$L = strtolower(substr((string) $loc, 0, 2)); if (($L !== 'en' && $L !== 'id') || !$v) continue;
			$out[$to][$L] = $from === 'keywords' ? array_values(array_map('strval', (array) $v)) : (string) $v;
		}
		return $out;
	}

	public function layoutfile($args, $request) {
		$sid = (int) ($args[0] ?? 0); $cid = $this->cid($request); $path = $this->outFile($cid, $sid);
		if (!self::$plugin->canManage($request) || !$sid || !is_file($path)) return $request->redirectUrl(self::$plugin->genPageUrl($request, 'layout'));
		while (ob_get_level()) ob_end_clean();
		header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
		header('Content-Disposition: attachment; filename="article-' . $sid . '-layout.docx"');
		header('Content-Length: ' . filesize($path)); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff');
		readfile($path);
		exit;
	}

	public function layoutdelete($args, $request) {
		return $this->layoutAction($request, function ($cid) use ($request) {
			$sid = (int) $request->getUserVar('submissionId');
			@unlink($this->outFile($cid, $sid)); self::$plugin->setLayoutData($cid, 'layouts', $sid, null);
			return 'Layout for article #' . $sid . ' deleted.';
		});
	}
}
