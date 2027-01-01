<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/widgets/CheesaWidgets.inc.php
 *
 * 13 blok sidebar (sebelumnya plugin Journal Portal Widgets). Diatur dari dashboard tema.
 * Nama blok dan tempat simpan pengaturan sama dengan plugin lama, jadi susunan sidebar dan isiannya langsung terpakai.
 * Warna, tombol cepat, media sosial, dan daftar editor memakai pengaturan tema, bukan pengaturan sendiri.
 */

import('lib.pkp.classes.plugins.BlockPlugin');
import('lib.pkp.classes.db.DAO');

class CheesaWidgets {

	const STORE = 'journalwidgetsplugin';

	/** id widget => nama di dashboard */
	const WIDGETS = [
		'issue'     => 'Journal Issue (cover)',
		'actions'   => 'Quick Actions (buttons and social media)',
		'menu'      => 'Journal Menu (with icons)',
		'diversity' => 'Author Diversity',
		'news'      => 'News (announcements)',
		'keywords'  => 'Keywords Cloud',
		'popular'   => 'Most Accessed',
		'editorial' => 'Editorial Board',
		'volumes'   => 'Published Volumes',
		'visitors'  => 'Visitors (OJS statistics)',
		'scholar'   => 'Google Scholar Citation',
		'scopus'    => 'Scopus Citation',
		'poster'    => 'Poster / Flyer',
	];

	/* nilai konstanta OJS 3.3 (ditulis langsung agar tidak bergantung pada urutan pemuatan kelas) */
	const ST_PUBLISHED = 3;          // STATUS_PUBLISHED
	const AT_SUBMISSION = 1048585;   // ASSOC_TYPE_SUBMISSION (0x0100009)
	const AT_PUBLICATION = 1048588;  // ASSOC_TYPE_PUBLICATION (0x010000c)

	/** isian Scopus lama (manual): tidak ada lagi di form, tetap dibaca sebagai cadangan sampai PDF dimasukkan */
	const SCOPUS_LEGACY = ['scopusCitations', 'scopusDocs', 'scopusYears', 'scopusUpdated'];

	/** pengaturan + nilai bawaan */
	public static function defaults() {
		return [
			'cacheHours' => '12',
			'menuItems' => "fa-bullseye|Focus & Scope|about\nfa-paper-plane|Submissions|about/submissions\nfa-users|Editorial Team|about/editorialTeam\nfa-shield|Privacy Statement|about/privacy\nfa-envelope|Contact|about/contact",
			'diversityMax' => '6',
			'diversityMore' => '',
			'newsMax' => '3',
			'keywordsMax' => '30',
			'popularMax' => '5',
			'popularPeriod' => 'all',
			'editorialMax' => '6',
			'volumesYears' => '5',
			'visitorsMax' => '10',
			'scholarUrl' => '', 'scholarSince' => '', 'scholarAll' => '', 'scholarAllSince' => '',
			'scholarH' => '', 'scholarHSince' => '', 'scholarI10' => '', 'scholarI10Since' => '',
			'scholarYears' => '', 'scholarUpdated' => '',
			'scopusUrl' => '', 'scopusDocsPdf' => '', 'scopusCitedPdf' => '', 'scopusCiteScore' => '', 'scopusCiteYear' => '', 'scopusSjr' => '', 'scopusSnip' => '', 'scopusQuartile' => '',
			'scopusCitations' => '', 'scopusDocs' => '', 'scopusH' => '', 'scopusYears' => '', 'scopusUpdated' => '',
			'posterTitle' => '', 'posterImg' => '', 'posterUrl' => '', 'posterAlt' => '',
		];
	}

	/** @var CheesaNoveltyThemePlugin */
	private $theme;

	public function __construct($theme) { $this->theme = $theme; }

	public function register() {
		HookRegistry::register('PluginRegistry::categoryLoaded::blocks', [$this, 'addBlocks']);
		HookRegistry::register('TemplateManager::display', [$this, 'addAssets']);
		HookRegistry::register('LoadHandler', [$this, 'loadScopusPage'], HOOK_SEQUENCE_CORE);
		// data statistik dihitung ulang saat artikel/terbitan diterbitkan atau ditarik
		foreach (['Publication::publish', 'Publication::unpublish', 'IssueGridHandler::publishIssue', 'IssueGridHandler::unpublishIssue'] as $h) {
			HookRegistry::register($h, [$this, 'onPublishChange']);
		}
	}

	/** Blok tema menggantikan blok bernama sama dari plugin lama bila plugin itu masih aktif. */
	public function addBlocks($hookName, $args) {
		foreach (self::WIDGETS as $id => $label) $args[0]['journalwidget' . $id] = new CheesaWidgetBlock($id, $label, $this, $this->theme->getPluginPath());
		return false;
	}

	/** Gaya hanya dimuat bila ada widget yang aktif di sidebar, atau di halaman Scopus. */
	public function addAssets($hookName, $args) {
		$request = Application::get()->getRequest(); $c = $request->getContext();
		if (!$c || !is_a($request->getRouter(), 'PKPPageRouter')) return false;
		if ($request->getRequestedPage() === 'scopusCitedness' || strpos(implode(',', array_filter((array) $c->getData('sidebar'), 'is_string')), 'journalwidget') !== false) {
			$args[0]->addStyleSheet('cheesaWidgets', $this->theme->assetUrl($request, 'styles/widgets.css'), ['contexts' => 'frontend']);
		}
		return false;
	}

	/** Halaman publik /scopusCitedness */
	public function loadScopusPage($hookName, $args) {
		if ($args[0] !== 'scopusCitedness') return false;
		$args[1] = 'index';
		require_once(__DIR__ . '/CheesaScopusHandler.inc.php');
		CheesaScopusHandler::$widgets = $this;
		define('HANDLER_CLASS', 'CheesaScopusHandler');
		return true;
	}

	public function theme() { return $this->theme; }

	/* ---------------- Pengaturan ---------------- */
	private function get($contextId, $key) { return DAORegistry::getDAO('PluginSettingsDAO')->getSetting((int) $contextId, self::STORE, $key); }
	private function put($contextId, $key, $v) { DAORegistry::getDAO('PluginSettingsDAO')->updateSetting((int) $contextId, self::STORE, $key, $v, 'string'); }

	/** Nilai yang dipakai; draf didahulukan saat pratinjau. */
	public function opt($contextId, $key) {
		$v = $this->theme->draftValue('w.' . $key);
		if ($v !== null) return $v;
		$v = $this->get($contextId, $key);
		if ($v === '-') return '';   // "-" = sengaja dikosongkan
		if ($v !== null && $v !== '') return $v;
		if ($key === 'editorialMax' && ($n = count($this->oldBoard($contextId)))) return (string) $n;
		return self::defaults()[$key] ?? '';
	}

	/** Isian yang tampil di dashboard. */
	public static function fields() { return array_values(array_diff(array_keys(self::defaults()), self::SCOPUS_LEGACY)); }

	public function save($contextId, $key, $v) { $this->put($contextId, $key, $v === '' && self::defaults()[$key] !== '' ? '-' : $v); }

	/** Daftar "Editorial Board" yang dulu diketik di Journal Widgets, dalam bentuk daftar Editors di dashboard. */
	public function oldBoard($contextId) {
		$out = []; $role = '';
		foreach (preg_split('/\r\n|\r|\n/', (string) $this->get($contextId, 'editorialList')) as $line) {
			$line = trim($line);
			if ($line === '' || $line === '-') continue;
			if ($line[0] === '#') { $role = trim(ltrim($line, '#')); continue; }
			$p = array_pad(array_map('trim', explode('|', $line)), 3, '');
			$out[] = array_filter(['name' => $p[0], 'role' => $role, 'aff' => $p[1], 'other' => preg_match('#^https?://#i', $p[2]) ? $p[2] : ''], 'strlen');
		}
		return $out;
	}

	/** Tombol dan media sosial yang dulu diisi di Journal Widgets; kosong bila belum pernah diisi. */
	public function oldQuick($contextId) {
		$out = [];
		foreach (['chSubmitUrl' => ['submitUrl', 'about/submissions'], 'chReviewerUrl' => ['reviewerUrl', 'user/register'], 'chSocial' => ['social', '']] as $n => $k) {
			$v = $this->get($contextId, $k[0]);
			if ($v === null) return [];
			$out[$n] = $v === '' ? $k[1] : ($v === '-' && $n === 'chSocial' ? '' : $v);
		}
		return $out;
	}

	/** Hook terbit/tarik artikel atau terbitan: kosongkan cache widget untuk jurnal itu. */
	public function onPublishChange($hookName, $args) {
		try {
			$cid = null;
			foreach ($args as $a) {
				if (is_object($a) && method_exists($a, 'getData') && $a->getData('contextId')) { $cid = (int) $a->getData('contextId'); break; }
				if (is_object($a) && method_exists($a, 'getJournalId') && $a->getJournalId()) { $cid = (int) $a->getJournalId(); break; }
			}
			if (!$cid) { $ctx = Application::get()->getRequest()->getContext(); $cid = $ctx ? (int) $ctx->getId() : 0; }
			if ($cid) $this->clearCache($cid);
		} catch (\Throwable $e) {
			error_log('journalWidgets cache: ' . $e->getMessage());
		}
		return false;
	}

	public function clearCache($contextId) {
		foreach (['diversity', 'keywords', 'popular', 'visitors', 'volumes'] as $k) $this->put($contextId, 'cache_' . $k, '');
	}

	/* ---------------- Render satu widget ---------------- */
	public function renderWidget($id, $request = null) {
		try {
			$request = $request ?: Application::get()->getRequest();
			$context = $request->getContext();
			if (!$context || !isset(self::WIDGETS[$id])) return '';
			require_once(__DIR__ . '/CheesaWidgetRender.inc.php');
			require_once(__DIR__ . '/CheesaScopusMatch.inc.php');
			$method = 'data' . ucfirst($id);
			return CheesaWidgetRender::$id($this->$method($context, $request));
		} catch (\Throwable $e) {
			error_log('journalWidgets[' . $id . ']: ' . $e->getMessage());
			return '';
		}
	}

	/* ===================== DATA ===================== */

	private function dataIssue($context, $request) {
		$issue = DAORegistry::getDAO('IssueDAO')->getCurrent($context->getId(), true);
		if (!$issue) return null;
		return [
			'title' => $this->issueLabel($issue),
			'journal' => $context->getLocalizedAcronym() ?: $context->getLocalizedName(),
			'cover' => $issue->getLocalizedCoverImageUrl(),
			'url' => $request->url(null, 'issue', 'view', $issue->getBestIssueId()),
			'archive' => $request->url(null, 'issue', 'archive'),
		];
	}

	private function dataActions($context, $request) {
		return [
			'buttons' => [
				['icon' => 'paper-plane', 'label' => 'Submit Your Paper', 'url' => $this->theme->quickUrl('chSubmitUrl', $request)],
				['icon' => 'user-circle', 'label' => 'Become a Reviewer', 'url' => $this->theme->quickUrl('chReviewerUrl', $request)],
			],
			'social' => array_map(function ($r) use ($request) {
				$icons = ['instagram' => 'instagram', 'whatsapp' => 'whatsapp', 'facebook' => 'facebook', 'twitter' => 'twitter', 'x' => 'twitter',
					'youtube' => 'youtube-play', 'linkedin' => 'linkedin', 'telegram' => 'telegram', 'tiktok' => 'music', 'email' => 'envelope', 'mail' => 'envelope', 'website' => 'globe'];
				$k = strtolower($r[0]);
				return ['name' => $r[0], 'icon' => isset($icons[$k]) ? $icons[$k] : 'link', 'url' => $this->resolveUrl($r[1], $request)];
			}, array_filter($this->lines($this->theme->getOption('chSocial'), 2), function ($r) { return $r[0] !== '' && $r[1] !== ''; })),
		];
	}

	private function dataMenu($context, $request) {
		$out = [];
		foreach ($this->lines($this->opt($context->getId(), 'menuItems'), 3) as $r) {
			if ($r[1] === '' || $r[2] === '') continue;
			$url = $this->resolveUrl($r[2], $request);
			$out[] = ['icon' => $r[0] ?: 'angle-right', 'label' => $r[1], 'url' => $url, 'ext' => (bool) preg_match('#^https?://#i', $r[2])];
		}
		return $out;
	}

	private function dataDiversity($context, $request) {
		$cid = $context->getId();
		$max = max(2, (int) $this->opt($cid, 'diversityMax'));
		// dihitung langsung setiap halaman dimuat (realtime; query ringan)
		$counts = call_user_func(function () use ($cid) {
			$sql = 'SELECT ast.setting_value AS code, COUNT(*) AS n
				FROM author_settings ast
				JOIN authors a ON a.author_id = ast.author_id
				JOIN submissions s ON s.current_publication_id = a.publication_id
				WHERE ast.setting_name = ? AND ast.setting_value <> ? AND s.context_id = ? AND s.status = ?
				GROUP BY ast.setting_value ORDER BY n DESC';
			$rows = [];
			foreach ($this->query($sql, ['country', '', (int) $cid, self::ST_PUBLISHED]) as $r) $rows[strtoupper($r['code'])] = (int) $r['n'];
			return $rows;
		});
		if (!$counts) return null;
		$total = array_sum($counts);
		$rows = []; $other = 0; $i = 0;
		foreach ($counts as $code => $n) {
			if ($i++ < $max - 1) $rows[] = ['code' => $code, 'name' => $this->countryName($code), 'pct' => $n / $total * 100];
			else $other += $n;
		}
		if ($other) $rows[] = ['code' => '', 'name' => 'Other', 'pct' => $other / $total * 100];
		$more = $this->opt($cid, 'diversityMore');
		return ['rows' => $rows, 'countries' => count($counts), 'more' => $more ? $this->resolveUrl($more, $request) : ''];
	}

	private function dataNews($context, $request) {
		$max = max(1, (int) $this->opt($context->getId(), 'newsMax'));
		$dao = DAORegistry::getDAO('AnnouncementDAO');
		// OJS 3.3 dapat mengembalikan DAOResultFactory, Generator, atau array: semuanya diterima
		if (method_exists($dao, 'getByAssocId')) {
			$res = $dao->getByAssocId(Application::get()->getContextAssocType(), $context->getId());
		} else {
			$res = Services::get('announcement')->getMany(['contextIds' => [$context->getId()], 'count' => $max * 3]);
		}
		$list = [];
		if (is_object($res) && method_exists($res, 'toArray') && !($res instanceof \Generator)) $list = $res->toArray();
		elseif (is_array($res)) $list = $res;
		elseif ($res instanceof \Traversable) foreach ($res as $a) { $list[] = $a; if (count($list) >= $max * 3) break; }
		$items = [];
		foreach ($list as $a) {
			if ($a->getDateExpire() && strtotime($a->getDateExpire()) < time()) continue;
			$text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $a->getLocalizedDescriptionShort())));
			if (function_exists('mb_strlen') && mb_strlen($text) > 150) $text = rtrim(mb_substr($text, 0, 147)) . '…';
			$items[] = [
				'title' => $a->getLocalizedTitle(),
				'date' => date('F j, Y', strtotime($a->getDatePosted())),
				'text' => $text,
				'url' => $request->url(null, 'announcement', 'view', $a->getId()),
			];
			if (count($items) >= $max) break;
		}
		return ['items' => $items, 'all' => $request->url(null, 'announcement')];
	}

	private function dataKeywords($context, $request) {
		$cid = $context->getId();
		$max = max(5, (int) $this->opt($cid, 'keywordsMax'));
		$rows = $this->cached($cid, 'keywords', function () use ($cid, $max) {
			$sql = 'SELECT LOWER(TRIM(cves.setting_value)) AS kw, COUNT(DISTINCT cv.assoc_id) AS n
				FROM controlled_vocab_entry_settings cves
				JOIN controlled_vocab_entries cve ON cve.controlled_vocab_entry_id = cves.controlled_vocab_entry_id
				JOIN controlled_vocabs cv ON cv.controlled_vocab_id = cve.controlled_vocab_id
				JOIN submissions s ON s.current_publication_id = cv.assoc_id
				WHERE cv.symbolic = ? AND cv.assoc_type = ? AND cves.setting_name = ? AND s.context_id = ? AND s.status = ?
				GROUP BY LOWER(TRIM(cves.setting_value)) ORDER BY n DESC, kw ASC LIMIT ' . (int) $max;
			$out = [];
			foreach ($this->query($sql, ['submissionKeyword', self::AT_PUBLICATION, 'submissionKeyword', (int) $cid, self::ST_PUBLISHED]) as $r) {
				if ($r['kw'] !== '') $out[] = ['kw' => $r['kw'], 'n' => (int) $r['n']];
			}
			usort($out, function ($a, $b) { return strcmp($a['kw'], $b['kw']); });   // urut abjad seperti awan kata
			return $out;
		});
		foreach ($rows as &$r) $r['url'] = $request->url(null, 'search', 'search', null, ['query' => $r['kw']]);
		return $rows;
	}

	private function dataPopular($context, $request) {
		$cid = $context->getId();
		$max = max(1, (int) $this->opt($cid, 'popularMax'));
		$period = $this->opt($cid, 'popularPeriod');
		$ids = $this->cached($cid, 'popular', function () use ($cid, $max, $period) {
			$params = [(int) $cid, self::AT_SUBMISSION, 'ojs::counter', self::ST_PUBLISHED];
			$where = '';
			if ($period === '12') { $where = ' AND m.month >= ?'; $params[] = date('Ym', strtotime('-12 months')); }
			$sql = 'SELECT m.submission_id AS id, SUM(m.metric) AS n FROM metrics m
				JOIN submissions s ON s.submission_id = m.submission_id
				WHERE m.context_id = ? AND m.assoc_type = ? AND m.metric_type = ? AND s.status = ?' . $where . '
				GROUP BY m.submission_id ORDER BY n DESC LIMIT ' . (int) $max;
			$out = [];
			foreach ($this->query($sql, $params) as $r) $out[] = [(int) $r['id'], (int) $r['n']];
			return $out;
		});
		$items = [];
		foreach ($ids as $x) {
			$sub = Services::get('submission')->get($x[0]);
			if (!$sub) continue;
			$pub = $sub->getCurrentPublication();
			$names = [];
			foreach ((array) $pub->getData('authors') as $au) $names[] = $au->getFullName();
			$authors = count($names) > 2 ? $names[0] . ', ' . $names[1] . ' et al.' : implode(', ', $names);
			$items[] = [
				'title' => $pub->getLocalizedFullTitle(),
				'url' => $request->url(null, 'article', 'view', $sub->getBestId()),
				'views' => $x[1],
				'date' => $pub->getData('datePublished') ? date('F j, Y', strtotime($pub->getData('datePublished'))) : '',
				'authors' => $authors,
			];
		}
		return $items;
	}

	/** Orang dari daftar Editors di dashboard (chBoard), dikelompokkan per peran. */
	private function dataEditorial($context, $request) {
		$groups = [];
		foreach (array_slice(CheesaThemeBoard::rows($this->theme->extra('chBoard')), 0, max(1, (int) $this->opt($context->getId(), 'editorialMax'))) as $r) {
			$role = trim((string) ($r['role'] ?? '')); $url = '';
			foreach (['scholar', 'scopus', 'sinta', 'orcid', 'other'] as $k) if ($url === '' && !empty($r[$k])) $url = strtok((string) $r[$k], "\n");
			if (!isset($groups[$role])) $groups[$role] = ['role' => $role, 'people' => []];
			$groups[$role]['people'][] = ['name' => $r['name'], 'aff' => (string) ($r['aff'] ?? ''), 'url' => $url];
		}
		return ['groups' => array_values($groups), 'more' => $this->theme->boardUrl($request)];
	}

	private function dataVolumes($context, $request) {
		$cid = $context->getId();
		$keep = max(1, (int) $this->opt($cid, 'volumesYears'));
		// realtime: terbitan baru langsung muncul tanpa menunggu cache
		$data = call_user_func(function () use ($cid) {
			$years = [];
			$result = DAORegistry::getDAO('IssueDAO')->getPublishedIssues($cid);
			while ($issue = $result->next()) {
				$y = $issue->getYear() ?: ($issue->getDatePublished() ? date('Y', strtotime($issue->getDatePublished())) : 'Other');
				$years[$y][] = ['id' => $issue->getBestIssueId(), 'label' => $this->issueLabel($issue, false),
					'v' => (int) $issue->getVolume(), 'n' => (int) $issue->getNumber()];
			}
			krsort($years);
			foreach ($years as &$list) usort($list, function ($a, $b) { return ($b['v'] - $a['v']) ?: ($b['n'] - $a['n']); });
			return $years;
		});
		if (!$data) return null;
		$all = array_keys($data);
		$years = [];
		foreach (array_slice($data, 0, $keep, true) as $y => $list) {
			foreach ($list as $it) $years[$y][] = ['label' => $it['label'], 'url' => $request->url(null, 'issue', 'view', $it['id'])];
		}
		$nums = array_filter($all, 'is_numeric');
		return [
			'years' => $years,
			'range' => $nums ? min($nums) . ' – ' . max($nums) : '',
			'archive' => $request->url(null, 'issue', 'archive'),
		];
	}

	private function dataVisitors($context, $request) {
		$cid = $context->getId();
		$max = max(2, (int) $this->opt($cid, 'visitorsMax'));
		$d = $this->cached($cid, 'visitors', function () use ($cid, $max) {
			$rows = [];
			$sql = 'SELECT country_id AS code, SUM(metric) AS n FROM metrics
				WHERE context_id = ? AND metric_type = ? AND country_id IS NOT NULL AND country_id <> ?
				GROUP BY country_id ORDER BY n DESC LIMIT ' . (int) $max;
			foreach ($this->query($sql, [(int) $cid, 'ojs::counter', '']) as $r) $rows[] = ['code' => strtoupper($r['code']), 'n' => (int) $r['n']];
			$total = 0;
			foreach ($this->query('SELECT SUM(metric) AS n FROM metrics WHERE context_id = ? AND metric_type = ?', [(int) $cid, 'ojs::counter']) as $r) $total = (int) $r['n'];
			return ['rows' => $rows, 'total' => $total];
		});
		foreach ($d['rows'] as &$r) $r['name'] = $this->countryName($r['code']);
		$d['period'] = 'All time';
		return $d;
	}

	private function dataScholar($context, $request) {
		$cid = $context->getId();
		$years = [];
		foreach (preg_split('/[,;\s]+/', (string) $this->opt($cid, 'scholarYears')) as $pair) {
			if (preg_match('/^(\d{4})\s*[:=]\s*(\d+)$/', trim($pair), $m)) $years[$m[1]] = (int) $m[2];
		}
		ksort($years);
		return [
			'url' => $this->opt($cid, 'scholarUrl'),
			'sinceLabel' => $this->opt($cid, 'scholarSince') ?: 'Since ' . (date('Y') - 5),
			'all' => $this->opt($cid, 'scholarAll'), 'since' => $this->opt($cid, 'scholarAllSince'),
			'h' => $this->opt($cid, 'scholarH'), 'hSince' => $this->opt($cid, 'scholarHSince'),
			'i10' => $this->opt($cid, 'scholarI10'), 'i10Since' => $this->opt($cid, 'scholarI10Since'),
			'years' => $years,
			'updated' => $this->opt($cid, 'scholarUpdated'),
		];
	}

	private function dataScopus($context, $request) {
		$cid = $context->getId();
		$s = $this->scopusSummary($cid);
		$years = [];
		$yearsAsOf = '';
		if (!empty($s['years'])) {
			$years = $s['years'];
			$yearsAsOf = $this->longDate($s['yearsDate']);
		} else {
			foreach (preg_split('/[,;\s]+/', (string) $this->opt($cid, 'scopusYears')) as $pair) {
				if (preg_match('/^(\d{4})\s*[:=]\s*(\d+)$/', trim($pair), $m)) $years[$m[1]] = (int) $m[2];
			}
			if ($years) $yearsAsOf = $this->opt($cid, 'scopusUpdated');
		}
		if ($years) {   // tahun tanpa sitasi tetap mendapat tempat di grafik
			$years += array_fill_keys(range(min(array_keys($years)), max(array_keys($years))), 0);
			ksort($years);
		}
		$dates = array_filter([$s['docs']['date'] ?? '', $s['citedby']['date'] ?? '']);
		return [
			'url' => $this->opt($cid, 'scopusUrl'),
			'page' => !empty($s['docs']) ? $request->url(null, 'scopusCitedness') : '',
			'citeScore' => $this->opt($cid, 'scopusCiteScore'), 'citeYear' => $this->opt($cid, 'scopusCiteYear'),
			'sjr' => $this->opt($cid, 'scopusSjr'), 'snip' => $this->opt($cid, 'scopusSnip'), 'quartile' => $this->opt($cid, 'scopusQuartile'),
			'citations' => (string) ($s['citedby']['total'] ?? $s['docs']['cites'] ?? $this->opt($cid, 'scopusCitations')),
			'docs' => (string) ($s['docs']['total'] ?? $this->opt($cid, 'scopusDocs')),
			'h' => $this->opt($cid, 'scopusH'),
			'years' => $years, 'yearsAsOf' => $yearsAsOf,
			'updated' => $dates ? $this->longDate(max($dates)) : $this->opt($cid, 'scopusUpdated'),
		];
	}

	/* ---------------- Data Scopus dari PDF ---------------- */

	/** ['docs' => [total, cites, date], 'citedby' => [total, date], 'years' => [tahun => n], 'yearsDate' => ...] */
	private function scopusSummary($contextId) {
		$s = json_decode((string) $this->get($contextId, 'scopusPdf'), true);
		return is_array($s) ? $s : [];
	}

	/** Daftar artikel disimpan terkompresi: kolom plugin_settings terbatas 64 KB. */
	private function scopusArticles($contextId) {
		$raw = base64_decode((string) $this->get($contextId, 'scopusPdfArticles'), true);
		$list = $raw ? json_decode((string) @gzuncompress($raw), true) : null;
		return is_array($list) ? $list : [];
	}

	/** Simpan hasil bacaan PDF dari browser. Bagian yang tidak dikirim tetap memakai data sebelumnya. */
	public function saveScopusPdf($contextId, $in) {
		if (!is_array($in)) return false;
		$s = $this->scopusSummary($contextId);
		$text = function ($v, $max) {
			$v = is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string) $v)) : '';
			return mb_substr($v, 0, $max, 'UTF-8');
		};
		$date = function ($v) { return is_string($v) && preg_match('/^\d{4}-\d\d-\d\d$/', $v) ? $v : date('Y-m-d'); };
		$count = function ($v) { return is_numeric($v) ? max(0, (int) $v) : 0; };
		$changed = false;

		if (!empty($in['docs']['rows']) && is_array($in['docs']['rows'])) {
			$rows = [];
			$cites = 0;
			foreach (array_slice($in['docs']['rows'], 0, 2000) as $r) {
				if (!is_array($r)) continue;
				$row = [$text($r['title'] ?? '', 600), $text($r['authors'] ?? '', 400), $text($r['source'] ?? '', 300), $count($r['year'] ?? 0), $count($r['cites'] ?? 0)];
				if ($row[0] === '' && $row[1] === '') continue;
				$rows[] = $row;
				$cites += $row[4];
			}
			$packed = $rows ? base64_encode(gzcompress(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 9)) : '';
			if ($packed === '' || strlen($packed) > 65000) return false;
			$this->put($contextId, 'scopusPdfArticles', $packed);
			$s['docs'] = ['total' => max(count($rows), $count($in['docs']['total'] ?? 0)), 'cites' => $cites, 'date' => $date($in['docs']['date'] ?? '')];
			$changed = true;
		}
		if (!empty($in['citedby']['total']) && $count($in['citedby']['total'])) {
			$s['citedby'] = ['total' => $count($in['citedby']['total']), 'date' => $date($in['citedby']['date'] ?? '')];
			$years = [];
			foreach ((array) ($in['citedby']['years'] ?? []) as $y => $n) {
				if (preg_match('/^(19|20)\d\d$/', (string) $y)) $years[(int) $y] = $count($n);
			}
			if ($years) {
				ksort($years);
				$s['years'] = $years;
				$s['yearsDate'] = $s['citedby']['date'];
			}
			$changed = true;
		}
		if ($changed) $this->put($contextId, 'scopusPdf', json_encode($s));
		return $changed;
	}

	/** Satu kalimat untuk dashboard: data mana yang sedang dipakai. */
	public function scopusStatus($contextId) {
		$s = $this->scopusSummary($contextId);
		if (!$s) return $this->opt($contextId, 'scopusCitations') !== '' ? 'No PDF imported yet. The widget shows the numbers that were typed in earlier.' : 'No PDF imported yet.';
		$out = [];
		if (!empty($s['docs'])) $out[] = $s['docs']['total'] . ' articles (PDF of ' . $s['docs']['date'] . ')';
		if (!empty($s['citedby'])) $out[] = $s['citedby']['total'] . ' citing documents (PDF of ' . $s['citedby']['date'] . ')';
		if (!empty($s['years'])) $out[] = 'chart per year (PDF of ' . $s['yearsDate'] . ')';
		return 'In use: ' . implode(', ', $out) . '.';
	}

	public function hasScopusPage($contextId) { return (string) $this->get($contextId, 'scopusPdfArticles') !== ''; }

	/** Data halaman /scopusCitedness; null bila daftar artikel belum ada. */
	public function scopusPageData($context, $request) {
		$cid = $context->getId();
		$rows = $this->scopusArticles($cid);
		if (!$rows) return null;
		require_once(__DIR__ . '/CheesaScopusMatch.inc.php');
		$match = new CheesaScopusMatch($this->publishedArticles($cid));
		$articles = [];
		foreach ($rows as $r) {
			$a = ['title' => $r[0], 'authors' => $r[1], 'source' => $r[2], 'year' => (int) $r[3], 'cites' => (int) $r[4], 'url' => ''];
			if ($hit = $match->find($a)) {
				$a['url'] = $request->url(null, 'article', 'view', $hit['id']);
				if (CheesaScopusMatch::isUntitled($a['title'])) $a['title'] = $hit['titles'][0];   // judul kosong di Scopus: pakai judul di OJS
			}
			$articles[] = $a;
		}
		usort($articles, function ($a, $b) { return ($b['year'] <=> $a['year']) ?: ($b['cites'] <=> $a['cites']) ?: strcmp($a['title'], $b['title']); });
		$s = $this->scopusSummary($cid);
		$sources = [];   // PDF sumber, biasanya di Google Drive
		foreach (['scopusDocsPdf' => 'Scopus document list (PDF)', 'scopusCitedPdf' => 'Scopus cited by (PDF)'] as $k => $label) {
			$url = trim($this->opt($cid, $k));
			if (preg_match('#^https?://#i', $url)) $sources[] = [$label, $url];
		}
		return ['articles' => $articles, 'sources' => $sources, 'citing' => $s['citedby']['total'] ?? 0, 'journal' => $context->getLocalizedAcronym() ?: $context->getLocalizedName()] + $this->dataScopus($context, $request);
	}

	/** Artikel terbit di OJS untuk CheesaScopusMatch: judul semua bahasa, nama penulis, volume, nomor, tahun, halaman. */
	private function publishedArticles($contextId) {
		$where = ' WHERE s.context_id = ? AND s.status = ?';
		$params = [(int) $contextId, self::ST_PUBLISHED];
		$out = [];
		$rows = $this->query('SELECT s.submission_id AS id, ps.setting_name AS name, ps.setting_value AS val FROM submissions s
			JOIN publication_settings ps ON ps.publication_id = s.current_publication_id' . $where . " AND ps.setting_name IN ('title', 'pages', 'issueId')", $params);
		$issueOf = [];
		foreach ($rows as $r) {
			$id = (int) $r['id'];
			if (!isset($out[$id])) $out[$id] = ['id' => $id, 'titles' => [], 'authors' => [], 'volume' => '', 'number' => '', 'year' => 0, 'pages' => ''];
			if ($r['name'] === 'title') { if (trim((string) $r['val']) !== '') $out[$id]['titles'][] = trim(strip_tags($r['val'])); }
			elseif ($r['name'] === 'pages') $out[$id]['pages'] = (string) $r['val'];
			else $issueOf[$id] = (int) $r['val'];
		}
		foreach ($out as $id => $a) if (!$a['titles']) unset($out[$id]);
		foreach ($this->query('SELECT s.submission_id AS id, a.author_id AS author, aus.setting_value AS val FROM submissions s
			JOIN authors a ON a.publication_id = s.current_publication_id
			JOIN author_settings aus ON aus.author_id = a.author_id' . $where . " AND aus.setting_name IN ('givenName', 'familyName') ORDER BY a.seq, a.author_id", $params) as $r) {
			$id = (int) $r['id'];
			if (isset($out[$id])) $out[$id]['authors'][$r['author']] = ($out[$id]['authors'][$r['author']] ?? '') . ' ' . $r['val'];
		}
		$issues = [];
		foreach ($this->query('SELECT issue_id AS id, volume, number, year FROM issues WHERE journal_id = ?', [(int) $contextId]) as $r) $issues[(int) $r['id']] = $r;
		foreach ($issueOf as $id => $issueId) {
			if (!isset($out[$id], $issues[$issueId])) continue;
			$i = $issues[$issueId];
			$out[$id] = ['volume' => (string) $i['volume'], 'number' => trim((string) $i['number']), 'year' => (int) $i['year']] + $out[$id];
		}
		return $out;
	}

	/** "2026-12-23" -> "23 December 2026" */
	private function longDate($ymd) {
		$t = strtotime((string) $ymd);
		return $t ? date('d F Y', $t) : '';
	}

	private function dataPoster($context, $request) {
		$cid = $context->getId();
		return [
			'title' => $this->opt($cid, 'posterTitle'),
			'img' => $this->opt($cid, 'posterImg'),
			'url' => $this->opt($cid, 'posterUrl') ? $this->resolveUrl($this->opt($cid, 'posterUrl'), $request) : '',
			'alt' => $this->opt($cid, 'posterAlt') ?: 'Poster',
		];
	}

	/* ===================== helper ===================== */

	private function query($sql, $params) {
		$dao = new DAO();
		$out = [];
		foreach ($dao->retrieve($sql, $params) as $row) $out[] = (array) $row;
		return $out;
	}

	/** Hasil query berat disimpan di plugin settings selama cacheHours jam. */
	private function cached($contextId, $key, $fn) {
		if ($this->theme->previewing()) return $fn();
		$ttl = max(1, (int) $this->opt($contextId, 'cacheHours')) * 3600;
		$raw = $this->get($contextId, 'cache_' . $key);
		if ($raw) {
			$o = json_decode($raw, true);
			if (is_array($o) && isset($o['t']) && time() - $o['t'] < $ttl) return $o['v'];
		}
		$v = $fn();
		$this->put($contextId, 'cache_' . $key, json_encode(['t' => time(), 'v' => $v]));
		return $v;
	}

	private function issueLabel($issue, $withYear = true) {
		$parts = [];
		if ($issue->getVolume()) $parts[] = 'Vol. ' . $issue->getVolume();
		if ($issue->getNumber()) $parts[] = 'No. ' . $issue->getNumber();
		$s = implode(' ', $parts);
		if ($withYear && $issue->getYear()) $s .= ($s ? ' ' : '') . '(' . $issue->getYear() . ')';
		return $s !== '' ? $s : $issue->getIssueIdentification();
	}

	/** "about/submissions" -> URL jurnal; URL penuh, "/path", "#anchor", mailto: dibiarkan. */
	public function resolveUrl($u, $request) {
		$u = trim((string) $u);
		if ($u === '') return '';
		if (preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $u)) return $u;
		$anchor = null;
		if (strpos($u, '#') !== false) list($u, $anchor) = explode('#', $u, 2);
		$query = null;
		if (strpos($u, '?') !== false) { list($u, $qs) = explode('?', $u, 2); parse_str($qs, $query); }
		$path = array_values(array_filter(explode('/', $u), 'strlen'));
		$page = array_shift($path);
		$op = array_shift($path);
		return $request->url(null, $page, $op, $path ?: null, $query, $anchor);
	}

	private function countryName($code) {
		static $countries = null;
		try {
			if ($countries === null) { $f = new \Sokil\IsoCodes\IsoCodesFactory(); $countries = $f->getCountries(); }
			$c = $countries->getByAlpha2(strtoupper($code));
			if ($c) return $c->getLocalName();
		} catch (\Throwable $e) {}
		return strtoupper($code);
	}

	private function lines($v, $cols) {
		$out = [];
		foreach (preg_split('/\r\n|\r|\n/', (string) $v) as $line) {
			$line = trim($line);
			if ($line === '') continue;
			$out[] = array_pad(array_map('trim', explode('|', $line, $cols)), $cols, '');
		}
		return $out;
	}
}

/** Satu blok sidebar. */
class CheesaWidgetBlock extends BlockPlugin {
	private $_id; private $_label; private $_widgets;

	public function __construct($id, $label, $widgets, $path) {
		$this->_id = $id; $this->_label = $label; $this->_widgets = $widgets;
		$this->pluginPath = $path; $this->pluginCategory = 'blocks';
		parent::__construct();
	}
	public function getName() { return 'journalwidget' . $this->_id; }
	public function getDisplayName() { return $this->_label; }
	public function getDescription() { return 'CHEESA Theme: ' . $this->_label; }
	public function getHideManagement() { return true; }
	public function getEnabled($contextId = null) { return true; }
	public function getSeq() { return 0; }
	public function getContents($templateMgr, $request = null) { return $this->_widgets->renderWidget($this->_id, $request); }
}
