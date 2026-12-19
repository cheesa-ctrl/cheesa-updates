<?php

/**
 * @file plugins/generic/cheesaFullText/pages/FullTextHandler.inc.php
 *
 * /index.php/<jurnal>/cheesafulltext
 *   manage     : pengelola — buat XML dari DOCX, aktifkan, pratinjau, hapus (perlu login)
 *   generate   : POST unggah DOCX -> JATS XML
 *   toggle     : POST aktif/nonaktif
 *   delete     : POST hapus XML hasil konversi
 *   read/<id>  : halaman baca publik (teks lengkap dari XML hasil konversi)
 */

import('classes.handler.Handler');
require_once(dirname(__DIR__) . '/classes/DocxToJats.inc.php');

use Illuminate\Database\Capsule\Manager as Capsule;

class FullTextHandler extends Handler {

	/** @var CheesaFullTextPlugin */
	public static $plugin;

	const PER_PAGE = 25;

	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment([ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR], ['manage', 'generate', 'toggle', 'delete']);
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

		$tm->assign([
			'ftJournal' => $context ? $context->getLocalizedName() : '',
			'ftRows' => $rows,
			'ftGenerateUrl' => $plugin->genPageUrl($request, 'generate'),
			'ftToggleUrl' => $plugin->genPageUrl($request, 'toggle'),
			'ftDeleteUrl' => $plugin->genPageUrl($request, 'delete'),
			'ftDashUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'submissions'),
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
		$meta = $context ? $this->meta($request, $context, $sid) : null;
		if ($meta) {
			// identitas naskah (judul, penulis, afiliasi, kata kunci) sudah tampil dari metadata OJS
			$r = $this->stripFrontMatter($r, !empty($meta['abstract']));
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
			'ftMetaJson' => json_encode($meta ? [
				'title' => $meta['title'], 'authors' => array_map(function ($a) { return ['given' => $a['given'], 'family' => $a['family']]; }, $meta['authors']),
				'journal' => $meta['journal'], 'abbr' => $meta['abbr'], 'issn' => $meta['issn'], 'volume' => $meta['volume'], 'number' => $meta['number'],
				'year' => $meta['year'], 'pages' => $meta['pages'], 'doi' => $meta['doi'], 'url' => $meta['articleUrl'], 'published' => $meta['published'],
				'keywords' => $meta['keywords'], 'abstract' => trim(html_entity_decode(strip_tags($meta['abstract']), ENT_QUOTES, 'UTF-8')), 'citation' => $meta['citation'],
				'publisher' => $meta['publisher'],
			] : null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
		]);
		return $tm->display($plugin->getTemplateResource('read.tpl'));
	}

	/* ------------------------------------------------------------------ metadata artikel (tampilan ala PLOS) */

	private function meta($request, $context, $sid) {
		try {
			$submission = Services::get('submission')->get((int) $sid);
			if (!$submission || (int) $submission->getData('contextId') !== (int) $context->getId()) return null;
			$pub = $submission->getCurrentPublication();
			if (!$pub) return null;
			$loc = AppLocale::getLocale(); $pri = $context->getPrimaryLocale();
			$L = function ($v) use ($loc, $pri) {
				if (!is_array($v)) return (string) $v;
				foreach ([$loc, $pri, 'en_US', 'en'] as $k) if (isset($v[$k]) && $v[$k] !== '' && $v[$k] !== null && $v[$k] !== []) return $v[$k];
				foreach ($v as $x) if ($x !== '' && $x !== null && $x !== []) return $x;
				return '';
			};
			$m = [];
			$full = method_exists($pub, 'getLocalizedFullTitle') ? $pub->getLocalizedFullTitle() : $L($pub->getData('title'));
			$m['titleHtml'] = strip_tags((string) $full, '<i><em><b><strong><sup><sub>');
			$m['title'] = trim(html_entity_decode(strip_tags((string) $full), ENT_QUOTES, 'UTF-8'));
			$abs = (string) $L($pub->getData('abstract'));
			$m['abstract'] = class_exists('PKPString') ? PKPString::stripUnsafeHtml($abs) : strip_tags($abs, '<p><i><em><b><strong><sup><sub><br>');
			$kw = $L($pub->getData('keywords'));
			$m['keywords'] = is_array($kw) ? array_values(array_filter(array_map('strval', $kw))) : [];

			// penulis + afiliasi bernomor
			$primary = (int) $pub->getData('primaryContactId');
			$affs = []; $authors = [];
			foreach ((array) $pub->getData('authors') as $a) {
				if (!is_object($a)) continue;
				$aff = trim((string) (method_exists($a, 'getLocalizedAffiliation') ? $a->getLocalizedAffiliation() : $L($a->getData('affiliation'))));
				$country = method_exists($a, 'getCountryLocalized') ? (string) $a->getCountryLocalized() : '';
				$affFull = trim($aff . ($country !== '' && stripos($aff, $country) === false ? ($aff !== '' ? ', ' : '') . $country : ''));
				$idx = 0;
				if ($affFull !== '') { $k = array_search($affFull, $affs, true); if ($k === false) { $affs[] = $affFull; $k = count($affs) - 1; } $idx = $k + 1; }
				$given = trim((string) $L($a->getData('givenName'))); $family = trim((string) $L($a->getData('familyName')));
				$orcid = (string) $a->getData('orcid');
				$authors[] = [
					'name' => trim($given . ' ' . $family) ?: (string) $a->getFullName(),
					'given' => $given, 'family' => $family !== '' ? $family : $given,
					'aff' => $idx, 'affText' => $affFull,
					'orcid' => $orcid !== '' ? (preg_match('#^https?://#', $orcid) ? $orcid : 'https://orcid.org/' . $orcid) : '',
					'email' => (string) $a->getEmail(),
					'corr' => (int) $a->getId() === $primary,
					'bio' => trim(strip_tags((string) $L($a->getData('biography')))),
					'initials' => mb_strtoupper(mb_substr($given !== '' ? $given : $family, 0, 1) . ($family !== '' && $given !== '' ? mb_substr($family, 0, 1) : '')),
				];
			}
			$m['authors'] = $authors; $m['affs'] = $affs;

			// terbitan, rubrik, halaman, DOI
			$m['journal'] = (string) $context->getLocalizedName();
			$m['abbr'] = (string) ($L($context->getData('abbreviation')) ?: $L($context->getData('acronym')) ?: $m['journal']);
			$m['issn'] = (string) ($context->getData('onlineIssn') ?: $context->getData('printIssn'));
			$m['publisher'] = (string) $context->getData('publisherInstitution');
			$m['homeUrl'] = $request->url(null, 'index');
			$m['articleUrl'] = $request->url(null, 'article', 'view', [$submission->getBestId()]);
			$m['pages'] = (string) $pub->getData('pages');
			$m['doi'] = (string) $pub->getStoredPubId('doi');
			$m['section'] = '';
			try { $sec = Application::get()->getSectionDAO()->getById((int) $pub->getData('sectionId')); if ($sec) $m['section'] = (string) $sec->getLocalizedTitle(); } catch (\Throwable $e) {}
			$m['volume'] = ''; $m['number'] = ''; $m['year'] = ''; $m['issueLabel'] = ''; $m['issueUrl'] = '';
			if ($pub->getData('issueId')) {
				$issue = DAORegistry::getDAO('IssueDAO')->getById((int) $pub->getData('issueId'));
				if ($issue) {
					$m['volume'] = (string) $issue->getVolume(); $m['number'] = (string) $issue->getNumber(); $m['year'] = (string) $issue->getYear();
					$m['issueLabel'] = (string) $issue->getIssueIdentification();
					$m['issueUrl'] = $request->url(null, 'issue', 'view', [$issue->getBestIssueId()]);
				}
			}
			// tanggal
			$fmt = function ($d) { $t = $d ? strtotime((string) $d) : false; return $t ? date('F j, Y', $t) : ''; };
			$m['published'] = $fmt($pub->getData('datePublished'));
			$m['publishedIso'] = $pub->getData('datePublished') ? substr((string) $pub->getData('datePublished'), 0, 10) : '';
			if ($m['year'] === '' && $m['publishedIso'] !== '') $m['year'] = substr($m['publishedIso'], 0, 4);
			$m['received'] = $fmt($submission->getData('dateSubmitted'));
			$m['accepted'] = '';
			try {
				$d = Capsule::table('edit_decisions')->where('submission_id', (int) $sid)->where('decision', 1)->orderBy('date_decided', 'desc')->value('date_decided');
				$m['accepted'] = $fmt($d);
			} catch (\Throwable $e) {}
			// hak cipta & lisensi
			$lic = (string) ($pub->getData('licenseUrl') ?: $context->getData('licenseUrl'));
			$m['licenseUrl'] = $lic; $m['licenseName'] = $this->licenseName($lic);
			$m['copyrightHolder'] = (string) $L($pub->getData('copyrightHolder'));
			$m['copyrightYear'] = (string) ($pub->getData('copyrightYear') ?: $m['year']);
			// PDF
			$m['pdfUrl'] = '';
			foreach ((array) $pub->getData('galleys') as $g) {
				$f = method_exists($g, 'getFile') ? $g->getFile() : null;
				if (($f && $f->getData('mimetype') === 'application/pdf') || stripos((string) $g->getLabel(), 'pdf') !== false) {
					$m['pdfUrl'] = $request->url(null, 'article', 'download', [$submission->getBestId(), $g->getBestGalleyId()]);
					$m['pdfViewUrl'] = $request->url(null, 'article', 'view', [$submission->getBestId(), $g->getBestGalleyId()]);
					break;
				}
			}
			// statistik
			$m['views'] = null; $m['downloads'] = null;
			try {
				$dao = DAORegistry::getDAO('MetricsDAO');
				$type = defined('OJS_METRIC_TYPE_COUNTER') ? OJS_METRIC_TYPE_COUNTER : 'ojs::counter';
				if ($dao && defined('STATISTICS_DIMENSION_ASSOC_TYPE')) {
					$v = $dao->getMetrics($type, [], [STATISTICS_DIMENSION_ASSOC_TYPE => ASSOC_TYPE_SUBMISSION, STATISTICS_DIMENSION_SUBMISSION_ID => (int) $sid]);
					$m['views'] = isset($v[0]['metric']) ? (int) $v[0]['metric'] : 0;
					$dl = $dao->getMetrics($type, [], [STATISTICS_DIMENSION_ASSOC_TYPE => ASSOC_TYPE_SUBMISSION_FILE, STATISTICS_DIMENSION_SUBMISSION_ID => (int) $sid]);
					$m['downloads'] = isset($dl[0]['metric']) ? (int) $dl[0]['metric'] : 0;
				}
			} catch (\Throwable $e) { $m['views'] = null; $m['downloads'] = null; }

			$m['citation'] = $this->citationText($m);
			return $m;
		} catch (\Throwable $e) {
			error_log('cheesaFullText meta: ' . $e->getMessage());
			return null;
		}
	}

	/** Gaya sitasi ringkas (seperti PLOS): Agustriyanto R, Setyopratomo P (2026) Judul. CHEESA 9(2): 83–94. https://doi.org/... */
	private function citationText(array $m) {
		$names = [];
		foreach ($m['authors'] as $a) {
			$ini = '';
			foreach (preg_split('/[\s\-]+/u', $a['given'] !== $a['family'] ? $a['given'] : '', -1, PREG_SPLIT_NO_EMPTY) as $part) $ini .= mb_strtoupper(mb_substr($part, 0, 1));
			$names[] = trim($a['family'] . ' ' . $ini);
		}
		$au = implode(', ', $names);
		$vol = $m['volume'] !== '' ? $m['volume'] . ($m['number'] !== '' ? '(' . $m['number'] . ')' : '') : '';
		$t = rtrim($m['title'], '. ');
		$s = $au . ($m['year'] !== '' ? ' (' . $m['year'] . ')' : '') . ' ' . $t . '. ' . $m['abbr'];
		if ($vol !== '') $s .= ' ' . $vol . ($m['pages'] !== '' ? ': ' . str_replace('-', '–', $m['pages']) : '');
		$s .= '. ' . ($m['doi'] !== '' ? 'https://doi.org/' . $m['doi'] : $m['articleUrl']);
		return trim($s);
	}

	private function licenseName($url) {
		if (!preg_match('#creativecommons\.org/licenses/([a-z\-]+)/([\d.]+)#i', (string) $url, $mm)) return $url !== '' ? 'License' : '';
		return 'CC ' . strtoupper($mm[1]) . ' ' . $mm[2];
	}

	/**
	 * Buang bagian awal naskah (judul, penulis, afiliasi, tabel korespondensi, kata kunci) yang ada sebelum bab pertama,
	 * serta bab "Abstract" bila abstrak OJS sudah ditampilkan.
	 */
	private function stripFrontMatter(array $r, $hasAbstract) {
		$html = (string) $r['html'];
		$open = '<div class="cft-body">';
		$b = strpos($html, $open);
		if ($b === false) return $r;
		$start = $b + strlen($open);
		$sec = strpos($html, '<section class="cft-', $start);
		if ($sec === false) return $r;
		$html = substr($html, 0, $start) . substr($html, $sec);
		if ($hasAbstract && preg_match('#<section class="cft-sec" id="(cft-abstra[ck]t[^"]*)">#', $html, $mm, PREG_OFFSET_CAPTURE, $start)
			&& $mm[0][1] === $start) {
			$end = strpos($html, '</section>', $mm[0][1]);
			$next = strpos($html, '<section', $mm[0][1] + 10);
			if ($end !== false && ($next === false || $next > $end)) {
				$html = substr($html, 0, $mm[0][1]) . substr($html, $end + strlen('</section>'));
				$r['toc'] = array_values(array_filter((array) $r['toc'], function ($t) use ($mm) { return $t[0] !== $mm[1][0]; }));
			}
		}
		$r['html'] = $html;
		$r['figures'] = substr_count($html, '<figure class="cft-fig"');
		$r['tables'] = substr_count($html, '<figure class="cft-table"');
		return $r;
	}

	/* ------------------------------------------------------------------ umum */

	private function flash($request, $ok, $err) { $request->getSession()->setSessionVar('cheesaFtFlash', json_encode(['ok' => $ok, 'err' => $err])); }
	private function popFlash($request) {
		$s = $request->getSession(); $f = (string) $s->getSessionVar('cheesaFtFlash'); $s->unsetSessionVar('cheesaFtFlash');
		return $f ? json_decode($f, true) : null;
	}
	public function setupTemplate($request) { parent::setupTemplate($request); }
}
