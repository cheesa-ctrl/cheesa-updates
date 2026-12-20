<?php

/**
 * @file plugins/generic/cheesaArtProcess/pages/ArtProcessHandler.inc.php
 *
 * /index.php/<jurnal>/artprocess
 *   index        : daftar publik (ID, judul, tahap, Turnitin utk terbit)
 *   view/<id>    : detail progres 8 tahap (stepper)
 *   manage       : halaman pengelola (isi Turnitin & tandai payment) — perlu login
 *   save         : POST simpan data pengelola
 */

import('classes.handler.Handler');

use Illuminate\Database\Capsule\Manager as Capsule;

class ArtProcessHandler extends Handler {

	/** @var CheesaArtProcessPlugin */
	public static $plugin;

	const PER_PAGE = 30;

	// status submission OJS
	const ST_QUEUED = 1;
	const ST_PUBLISHED = 3;
	const ST_DECLINED = 4;
	const ST_SCHEDULED = 5;

	// workflow stage
	const STG_SUBMISSION = 1;
	const STG_INTERNAL = 2;
	const STG_EXTERNAL = 3;
	const STG_EDITING = 4;
	const STG_PRODUCTION = 5;

	// peran editor
	const R_EDITOR = 16;
	const R_SECTION = 17;

	// review round status (OJS 3.3)
	const RR_REVISIONS_REQUESTED = 1;
	const RR_RESUBMIT_FOR_REVIEW = 2;

	const STEPS = ['Submission', 'Editor Assignment', 'Peer Review', 'Revision', 'Payment', 'Editing', 'Production', 'Published'];

	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment([ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR], ['manage', 'save']);
	}

	public function authorize($request, &$args, $roleAssignments) {
		// index & view publik (tanpa login)
		if (in_array($request->getRequestedOp(), ['index', 'view'], true)) return true;
		import('lib.pkp.classes.security.authorization.ContextAccessPolicy');
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	/* ------------------------------------------------------------------ util data */

	private function cid($request) { $c = $request->getContext(); return $c ? (int) $c->getId() : 0; }

	private function titleOf($sid, $primaryLocale) {
		$rows = Capsule::table('submissions as s')
			->join('publication_settings as ps', 'ps.publication_id', '=', 's.current_publication_id')
			->where('s.submission_id', (int) $sid)->where('ps.setting_name', 'title')
			->get(['ps.locale', 'ps.setting_value']);
		$t = '';
		foreach ($rows as $r) { if ($t === '' || $r->locale === $primaryLocale) $t = (string) $r->setting_value; }
		return $t !== '' ? $t : ('Artikel #' . (int) $sid);
	}

	private function titlesFor(array $ids, $primaryLocale) {
		if (!$ids) return [];
		$rows = Capsule::table('submissions as s')
			->join('publication_settings as ps', 'ps.publication_id', '=', 's.current_publication_id')
			->whereIn('s.submission_id', $ids)->where('ps.setting_name', 'title')
			->get(['s.submission_id', 'ps.locale', 'ps.setting_value']);
		$out = [];
		foreach ($rows as $r) {
			$sid = (int) $r->submission_id;
			if (!isset($out[$sid]) || $r->locale === $primaryLocale) $out[$sid] = (string) $r->setting_value;
		}
		return $out;
	}

	/** Info terbitan per submission: sid => ['label'=>'Vol. X No. Y (Year)', 'id'=>issueId]. */
	private function issueLabels(array $ids) {
		if (!$ids) return [];
		$rows = null;
		try {
			$rows = Capsule::table('submissions as s')
				->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
				->join('issues as i', 'i.issue_id', '=', 'p.issue_id')
				->whereIn('s.submission_id', $ids)
				->get(['s.submission_id', 'i.issue_id', 'i.volume', 'i.number', 'i.year']);
		} catch (\Throwable $e) {
			// fallback: issueId tersimpan di publication_settings (varian OJS tertentu)
			try {
				$rows = Capsule::table('submissions as s')
					->join('publication_settings as ps', function ($j) { $j->on('ps.publication_id', '=', 's.current_publication_id'); })
					->join('issues as i', 'i.issue_id', '=', 'ps.setting_value')
					->where('ps.setting_name', 'issueId')
					->whereIn('s.submission_id', $ids)
					->get(['s.submission_id', 'i.issue_id', 'i.volume', 'i.number', 'i.year']);
			} catch (\Throwable $e2) { return []; }
		}
		$out = [];
		foreach ($rows as $r) {
			$parts = [];
			if (trim((string) $r->volume) !== '') $parts[] = 'Vol. ' . $r->volume;
			if (trim((string) $r->number) !== '') $parts[] = 'No. ' . $r->number;
			$label = implode(' ', $parts);
			if (trim((string) $r->year) !== '') $label .= ($label !== '' ? ' ' : '') . '(' . $r->year . ')';
			if ($label !== '') $out[(int) $r->submission_id] = ['label' => $label, 'id' => (int) $r->issue_id];
		}
		return $out;
	}

	/**
	 * Tautan "Read full text" bila plugin cheesaFullText punya XML aktif untuk artikel ini.
	 * Dibaca defensif dari plugin_settings (toleran casing); gagal = tanpa tautan, tanpa error.
	 */
	private function fullTextUrl($cid, $sid, $request) {
		try {
			$row = Capsule::table('plugin_settings')
				->where('context_id', $cid)
				->where('setting_name', 'generated')
				->whereRaw('LOWER(plugin_name) LIKE ?', ['%fulltext%'])
				->value('setting_value');
			if (!$row) return '';
			$map = @unserialize((string) $row);
			if (!is_array($map)) { $map = json_decode((string) $row, true); }
			if (!is_array($map) || empty($map[(string) $sid])) return '';
			$rec = $map[(string) $sid];
			if (empty($rec['active'])) return '';
			return $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'cheesafulltext', 'read', [(int) $sid]);
		} catch (\Throwable $e) { return ''; }
	}

	private function hasEditor($cid, $sid) {
		return Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->where('sa.submission_id', (int) $sid)->where('ug.context_id', $cid)
			->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])->exists();
	}

	/** Info ronde review terakhir: [roundNum, total, completed, status]. */
	private function reviewInfo($sid) {
		$round = Capsule::table('review_rounds')->where('submission_id', (int) $sid)
			->orderBy('round', 'desc')->first();
		if (!$round) return null;
		$rid = (int) $round->review_round_id;
		$total = (int) Capsule::table('review_assignments')->where('review_round_id', $rid)
			->where('declined', 0)->where('cancelled', 0)->count();
		$completed = (int) Capsule::table('review_assignments')->where('review_round_id', $rid)
			->where('declined', 0)->where('cancelled', 0)->whereNotNull('date_completed')->count();
		return ['round' => (int) $round->round, 'total' => $total, 'completed' => $completed, 'status' => (int) ($round->status ?? 0)];
	}

	private function paymentDone($cid, $sid) {
		// 1) ditandai editor
		$manual = self::$plugin->dataMap($cid, 'paymentDone');
		if (!empty($manual[(string) $sid])) return true;
		// 2) pembayaran OJS yang tercatat untuk submission ini
		try {
			return Capsule::table('completed_payments')->where('context_id', $cid)->where('assoc_id', (int) $sid)->exists();
		} catch (\Throwable $e) { return false; }
	}

	/**
	 * Hitung progres 8 tahap. Mengembalikan:
	 *   ['current'=>1..8, 'declined'=>bool, 'steps'=>[['num','label','state','detail'],...], 'label'=>current label]
	 */
	private function progress($cid, $row) {
		$sid = (int) $row->submission_id;
		$status = (int) $row->status;
		$stage = (int) $row->stage_id;
		$submitted = !empty($row->date_submitted);
		$published = ($status === self::ST_PUBLISHED);
		$declined = ($status === self::ST_DECLINED);

		$details = array_fill(1, 8, '');
		if ($this->hasEditor($cid, $sid)) $details[2] = 'Assigned';

		$rv = $this->reviewInfo($sid);
		if ($rv) $details[3] = 'Round ' . $rv['round'] . ': ' . $rv['completed'] . ' of ' . $rv['total'] . ' reviews completed';

		// tentukan tahap saat ini
		if ($published) {
			$cur = 8;
		} elseif ($stage >= self::STG_PRODUCTION || $status === self::ST_SCHEDULED) {
			$cur = 7;
		} elseif ($stage === self::STG_EDITING) {
			$cur = $this->paymentDone($cid, $sid) ? 6 : 5;
		} elseif ($stage === self::STG_EXTERNAL || $stage === self::STG_INTERNAL) {
			if ($rv && in_array($rv['status'], [self::RR_REVISIONS_REQUESTED, self::RR_RESUBMIT_FOR_REVIEW], true)) {
				$cur = 4;
				$details[4] = 'Waiting for the revision, round ' . $rv['round'];
			} elseif ($rv && $rv['total'] > 0 && $rv['completed'] >= $rv['total']) {
				$cur = 3; // review selesai, menunggu keputusan editor
			} else {
				$cur = 3;
			}
		} elseif ($stage === self::STG_SUBMISSION) {
			$cur = $this->hasEditor($cid, $sid) ? 3 : ($submitted ? 2 : 1);
		} else {
			$cur = $submitted ? 2 : 1;
		}

		$steps = [];
		for ($i = 1; $i <= 8; $i++) {
			$state = ($i < $cur) ? 'done' : (($i === $cur) ? 'current' : 'pending');
			if ($published && $i === 8) $state = 'done';
			if ($declined && $i === $cur) $state = 'declined';
			$steps[] = ['num' => $i, 'label' => self::STEPS[$i - 1], 'state' => $state, 'detail' => $details[$i]];
		}

		$label = $published ? 'Published' : ($declined ? 'Declined' : self::STEPS[$cur - 1]);
		return ['current' => $cur, 'declined' => $declined, 'published' => $published, 'steps' => $steps, 'label' => $label];
	}

	private function stageLabelClass($label) {
		$map = [
			'Submission' => 'g', 'Editor Assignment' => 'g', 'Peer Review' => 'b', 'Revision' => 'o',
			'Payment' => 'o', 'Editing' => 'p', 'Production' => 'p', 'Published' => 'ok', 'Declined' => 'no',
		];
		return $map[$label] ?? 'g';
	}

	/* ------------------------------------------------------------------ daftar publik */

	public function index($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$primary = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();

		$q = trim((string) $request->getUserVar('q'));
		$page = max(1, (int) $request->getUserVar('p'));

		$base = Capsule::table('submissions')->where('context_id', $cid);
		// semua submission termasuk ditolak; kecualikan yang masih draft belum submit
		$base->whereNotNull('date_submitted');

		$ids = $base->orderBy('submission_id', 'desc')->pluck('submission_id')->map(function ($v) { return (int) $v; })->all();
		$titles = $this->titlesFor($ids, $primary);

		if ($q !== '') {
			$needle = mb_strtolower($q);
			$ids = array_values(array_filter($ids, function ($sid) use ($needle, $titles) {
				return ((string) $sid === $needle) || (mb_strpos(mb_strtolower($titles[$sid] ?? ''), $needle) !== false);
			}));
		}

		$total = count($ids);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $pages);
		$slice = array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

		$turn = $plugin->dataMap($cid, 'turnitin');
		$files = $plugin->dataMap($cid, 'turnitinFile');
		$issues = $this->issueLabels($slice);
		$d = $request->getDispatcher();
		$rows = [];
		if ($slice) {
			$meta = Capsule::table('submissions')->whereIn('submission_id', $slice)
				->get(['submission_id', 'status', 'stage_id', 'date_submitted'])->keyBy('submission_id');
			foreach ($slice as $sid) {
				$m = $meta[$sid] ?? null;
				if (!$m) continue;
				$pr = $this->progress($cid, $m);
				$ii = ($pr['published'] && !empty($issues[$sid])) ? $issues[$sid] : null;
				$rows[] = [
					'id' => $sid,
					'title' => $titles[$sid] ?? ('Artikel #' . $sid),
					'label' => $pr['label'],
					'cls' => $this->stageLabelClass($pr['label']),
					'issue' => $ii ? $ii['label'] : '',
					'issueUrl' => $ii ? $d->url($request, ROUTE_PAGE, null, 'issue', 'view', [$ii['id']]) : '',
					'articleUrl' => $pr['published'] ? $d->url($request, ROUTE_PAGE, null, 'article', 'view', [$sid]) : '',
					'turnitin' => !empty($turn[(string) $sid]) ? $turn[(string) $sid] : '',
					'reportUrl' => !empty($files[(string) $sid]) ? $files[(string) $sid] : '',
					'url' => $plugin->pageUrl($request, 'view', [$sid]),
				];
			}
		}

		$tm->assign([
			'apJournal' => $context ? $context->getLocalizedName() : '',
			'apRows' => $rows,
			'apQ' => $q,
			'apPage' => $page,
			'apPages' => $pages,
			'apTotal' => $total,
			'apBaseUrl' => $plugin->pageUrl($request),
		]);
		return $tm->display($plugin->getTemplateResource('list.tpl'));
	}

	/* ------------------------------------------------------------------ detail publik */

	public function view($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$primary = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();

		$sid = (int) (isset($args[0]) ? $args[0] : $request->getUserVar('id'));
		$m = $sid ? Capsule::table('submissions')->where('context_id', $cid)->where('submission_id', $sid)
			->whereNotNull('date_submitted')->first(['submission_id', 'status', 'stage_id', 'date_submitted']) : null;

		if (!$m) {
			$tm->assign(['apJournal' => $context ? $context->getLocalizedName() : '', 'apNotFound' => true, 'apBaseUrl' => $plugin->pageUrl($request)]);
			return $tm->display($plugin->getTemplateResource('detail.tpl'));
		}

		$pr = $this->progress($cid, $m);
		$turn = $plugin->dataMap($cid, 'turnitin');
		$files = $plugin->dataMap($cid, 'turnitinFile');
		$il = $this->issueLabels([$sid]);
		$ii = ($pr['published'] && !empty($il[$sid])) ? $il[$sid] : null;

		$tm->assign([
			'apJournal' => $context ? $context->getLocalizedName() : '',
			'apId' => $sid,
			'apTitle' => $this->titleOf($sid, $primary),
			'apSteps' => $pr['steps'],
			'apLabel' => $pr['label'],
			'apCls' => $this->stageLabelClass($pr['label']),
			'apPublished' => $pr['published'],
			'apDeclined' => $pr['declined'],
			'apTurnitin' => !empty($turn[(string) $sid]) ? $turn[(string) $sid] : '',
			'apReportUrl' => !empty($files[(string) $sid]) ? $files[(string) $sid] : '',
			'apIssue' => $ii ? $ii['label'] : '',
			'apIssueUrl' => $ii ? $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'issue', 'view', [$ii['id']]) : '',
			'apArticleUrl' => $pr['published'] ? $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'article', 'view', [$sid]) : '',
			'apFullTextUrl' => $this->fullTextUrl($cid, $sid, $request),
			'apBaseUrl' => $plugin->pageUrl($request),
		]);
		return $tm->display($plugin->getTemplateResource('detail.tpl'));
	}

	/* ------------------------------------------------------------------ pengelola (login) */

	public function manage($args, $request) {
		$plugin = self::$plugin;
		if (!$plugin->canManage($request)) return $request->redirectUrl($plugin->pageUrl($request));
		$tm = TemplateManager::getManager($request);
		$this->setupTemplate($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$primary = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();

		$q = trim((string) $request->getUserVar('q'));
		$page = max(1, (int) $request->getUserVar('p'));

		$ids = Capsule::table('submissions')->where('context_id', $cid)->whereNotNull('date_submitted')
			->orderBy('submission_id', 'desc')->pluck('submission_id')->map(function ($v) { return (int) $v; })->all();
		$titles = $this->titlesFor($ids, $primary);
		if ($q !== '') {
			$needle = mb_strtolower($q);
			$ids = array_values(array_filter($ids, function ($sid) use ($needle, $titles) {
				return ((string) $sid === $needle) || (mb_strpos(mb_strtolower($titles[$sid] ?? ''), $needle) !== false);
			}));
		}
		$total = count($ids);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $pages);
		$slice = array_slice($ids, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

		$turn = $plugin->dataMap($cid, 'turnitin');
		$pay = $plugin->dataMap($cid, 'paymentDone');
		$files = $plugin->dataMap($cid, 'turnitinFile');
		$rows = [];
		if ($slice) {
			$meta = Capsule::table('submissions')->whereIn('submission_id', $slice)
				->get(['submission_id', 'status', 'stage_id', 'date_submitted'])->keyBy('submission_id');
			foreach ($slice as $sid) {
				$m = $meta[$sid] ?? null; if (!$m) continue;
				$pr = $this->progress($cid, $m);
				$rows[] = [
					'id' => $sid,
					'title' => $titles[$sid] ?? ('Artikel #' . $sid),
					'label' => $pr['label'],
					'published' => $pr['published'],
					'turnitin' => (string) ($turn[(string) $sid] ?? ''),
					'paid' => !empty($pay[(string) $sid]),
					'file' => (string) ($files[(string) $sid] ?? ''),
					'localFile' => strpos((string) ($files[(string) $sid] ?? ''), '/cheesaTurnitin-') !== false,   // unggahan lama di server
				];
			}
		}

		$tm->assign(array_merge($this->common($request), [
			'apRows' => $rows, 'apQ' => $q, 'apPage' => $page, 'apPages' => $pages, 'apTotal' => $total,
			'apSaveUrl' => $plugin->pageUrl($request, 'save'),
			'apManageUrl' => $plugin->pageUrl($request, 'manage'),
			'apPublicUrl' => $plugin->pageUrl($request),
			'apFlash' => $this->popFlash($request),
		]));
		return $tm->display($plugin->getTemplateResource('manage.tpl'));
	}

	public function save($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Invalid request.');
			if (!$plugin->canManage($request)) throw new Exception('Not authorized.');
			$sid = (string) (int) $request->getUserVar('submissionId');
			if ($sid === '0') throw new Exception('Article not recognized.');

			$turn = $plugin->dataMap($cid, 'turnitin');
			$pay = $plugin->dataMap($cid, 'paymentDone');
			$files = $plugin->dataMap($cid, 'turnitinFile');

			// normalkan Turnitin ke angka (buang "%", spasi, dsb); ditampilkan dengan "%"
			$t = preg_replace('/[^0-9.]/', '', (string) $request->getUserVar('turnitin'));
			if ($t === '' || $t === '.') unset($turn[$sid]); else $turn[$sid] = $t;

			if ($request->getUserVar('paid')) $pay[$sid] = true; else unset($pay[$sid]);

			// laporan Turnitin: LINK Google Drive (tidak ada unggahan ke server, agar tidak menambah ukuran backup)
			$old = (string) ($files[$sid] ?? '');
			$link = trim((string) $request->getUserVar('turnitinLink'));
			$up = false;
			if ($request->getUserVar('removeFile')) { unset($files[$sid]); $link = ''; }
			if ($link !== '' && $link !== $old) { $files[$sid] = $this->driveLink($link); $up = true; }
			// berkas lama di server (unggahan versi sebelumnya) dihapus bila sudah diganti link atau dihapus
			if ($old !== '' && ($files[$sid] ?? '') !== $old) $this->removeLocalFile($cid, $old);

			$plugin->setData($cid, 'turnitin', $turn);
			$plugin->setData($cid, 'paymentDone', $pay);
			$plugin->setData($cid, 'turnitinFile', $files);
			$ok = 'Article #' . $sid . ' saved.' . ($up ? ' Plagiarism report link saved.' : '');
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$request->getSession()->setSessionVar('cheesaApFlash', json_encode(['ok' => $ok, 'err' => $err]));
		return $request->redirectUrl($plugin->pageUrl($request, 'manage', null, ['q' => (string) $request->getUserVar('q'), 'p' => (string) $request->getUserVar('p')]));
	}

	/**
	 * Rapikan & periksa link laporan Turnitin. Disarankan Google Drive (file → Bagikan → "Siapa saja yang memiliki link").
	 * Link Drive diseragamkan ke bentuk .../file/d/ID/view; link https lain tetap diterima apa adanya.
	 */
	private function driveLink($url) {
		if (!preg_match('#^https://#i', $url)) throw new Exception('The report link must start with https:// (e.g. a Google Drive share link).');
		if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) throw new Exception('The report link is not a valid URL.');
		$host = strtolower((string) parse_url($url, PHP_URL_HOST));
		if (preg_match('/(^|\.)(drive|docs)\.google\.com$/', $host)) {
			$id = '';
			if (preg_match('#/(?:file/d|document/d|presentation/d|spreadsheets/d)/([A-Za-z0-9_-]{10,})#', $url, $m)) $id = $m[1];
			elseif (preg_match('#[?&]id=([A-Za-z0-9_-]{10,})#', $url, $m)) $id = $m[1];
			if ($id && strpos($url, '/document/d/') === false && strpos($url, '/presentation/d/') === false && strpos($url, '/spreadsheets/d/') === false)
				return 'https://drive.google.com/file/d/' . $id . '/view';
		}
		return $url;
	}

	/** Hapus berkas Turnitin lama hasil unggahan versi sebelumnya (cheesaTurnitin-ID.ext) dari public files jurnal. */
	private function removeLocalFile($cid, $url) {
		try {
			if (!preg_match('#/(cheesaTurnitin-\d+\.(?:pdf|png|jpe?g))(?:\?|$)#i', $url, $m)) return;
			import('classes.file.PublicFileManager');
			$pfm = new PublicFileManager();
			$pfm->removeContextFile($cid, $m[1]);
		} catch (\Throwable $e) { error_log('cheesaArtProcess remove file: ' . $e->getMessage()); }
	}

	/* ------------------------------------------------------------------ umum */

	private function common($request) {
		$d = $request->getDispatcher();
		return [
			'apJournal' => $request->getContext() ? $request->getContext()->getLocalizedName() : '',
			'apDashUrl' => $d->url($request, ROUTE_PAGE, null, 'submissions'),
		];
	}

	private function popFlash($request) {
		$s = $request->getSession();
		$f = (string) $s->getSessionVar('cheesaApFlash');
		$s->unsetSessionVar('cheesaApFlash');
		return $f ? json_decode($f, true) : null;
	}

	public function setupTemplate($request) { parent::setupTemplate($request); }
}
