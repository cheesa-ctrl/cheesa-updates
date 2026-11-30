<?php

/**
 * @file plugins/generic/cheesaRecap/pages/RecapHandler.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class RecapHandler
 * @ingroup plugins_generic_cheesaRecap
 *
 * @brief Halaman Rekap Kontributor:
 *  index -> tabel editor & reviewer dengan filter tahun (dan ekspor CSV).
 *
 * "Bekerja" dihitung dari penugasan:
 *  - Reviewer: setiap penugasan review (review_assignments).
 *  - Editor: jumlah artikel yang ditugaskan kepadanya (stage_assignments
 *    dengan peran Manajer Jurnal / Editor Bagian).
 * Tahun diambil dari tanggal penugasan, jatuh ke tanggal submit bila kosong.
 * Data OJS lama digabung dari CSV yang diimpor di pengaturan plugin.
 */

use Illuminate\Database\Capsule\Manager as Capsule;

import('classes.handler.Handler');

class RecapHandler extends Handler {

	/** @var CheesaRecapPlugin */
	static $plugin;

	/** @var string */
	protected $error = '';

	/**
	 * @param $plugin CheesaRecapPlugin
	 */
	static function setPlugin($plugin) {
		self::$plugin = $plugin;
	}

	function __construct() {
		parent::__construct();
		$this->addRoleAssignment(
			[ROLE_ID_MANAGER, ROLE_ID_SITE_ADMIN],
			['index']
		);
	}

	/**
	 * @copydoc PKPHandler::authorize()
	 */
	function authorize($request, &$args, $roleAssignments) {
		import('lib.pkp.classes.security.authorization.ContextAccessPolicy');
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	/**
	 * The recap page.
	 * @param $args array
	 * @param $request PKPRequest
	 */
	function index($args, $request) {
		$context = $request->getContext();
		if (!$context) {
			$request->redirect(null, 'index');
			return;
		}
		$recap = $this->buildRecap($context->getId());

		$selectedYear = trim((string) $request->getUserVar('year'));
		$role = $request->getUserVar('role'); // '', 'editor', 'reviewer'
		$allYears = $recap['years'];
		$yearsCols = ($selectedYear !== '' && in_array($selectedYear, $allYears)) ? [$selectedYear] : $allYears;

		$editors = $this->_tableRows($recap['people']['editor'], $yearsCols);
		$reviewers = $this->_tableRows($recap['people']['reviewer'], $yearsCols);

		if ($request->getUserVar('format') === 'csv') {
			$this->_downloadCsv($context, $selectedYear, $yearsCols, $editors, $reviewers);
			return;
		}

		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign([
			'pageTitle' => 'Rekap Kontributor',
			'journalName' => $context->getLocalizedName(),
			'allYears' => $allYears,
			'selectedYear' => $selectedYear,
			'role' => $role,
			'yearsCols' => $yearsCols,
			'editors' => ($role === 'reviewer') ? [] : $editors,
			'reviewers' => ($role === 'editor') ? [] : $reviewers,
			'editorTotal' => count($editors),
			'reviewerTotal' => count($reviewers),
			'baseUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, CheesaRecapPlugin::RECAP_PAGE, 'index'),
			'backUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'submissions'),
			'recapError' => $this->error,
		]);
		return $templateMgr->display(self::$plugin->getTemplateResource('recap.tpl'));
	}

	//
	// Data
	//
	/**
	 * @param $contextId int
	 * @return array ['people' => ['editor'=>[...], 'reviewer'=>[...]], 'years' => [desc]]
	 */
	protected function buildRecap($contextId) {
		$people = ['editor' => [], 'reviewer' => []];
		$years = [];
		$uids = [];

		// Live reviewers: only reviewers who actually submitted a review
		// (date_completed set), so declined / no-response assignments are excluded.
		try {
			$rows = Capsule::table('review_assignments as ra')
				->join('submissions as s', 's.submission_id', '=', 'ra.submission_id')
				->where('s.context_id', (int) $contextId)
				->whereNotNull('ra.date_completed')
				->get(['ra.reviewer_id as uid', 'ra.date_completed as d1', 's.date_submitted as d2']);
			foreach ($rows as $r) {
				$yr = $this->_yearOf($r->d1, $r->d2);
				$this->_addLive($people['reviewer'], (int) $r->uid, $yr, 1);
				$uids[(int) $r->uid] = true;
				if ($yr) $years[$yr] = true;
			}
		} catch (\Throwable $e) {
			$this->error = 'Query reviewer gagal: ' . $e->getMessage();
		}

		// Live editors: distinct submissions assigned, by editor roles.
		try {
			$rows = Capsule::table('stage_assignments as sa')
				->join('submissions as s', 's.submission_id', '=', 'sa.submission_id')
				->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
				->where('s.context_id', (int) $contextId)
				->whereIn('ug.role_id', [ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR])
				->get(['sa.user_id as uid', 'sa.date_assigned as d1', 's.date_submitted as d2', 'sa.submission_id as sid']);
			$seen = [];
			foreach ($rows as $r) {
				$yr = $this->_yearOf($r->d1, $r->d2);
				$k = $r->uid . '|' . $yr . '|' . $r->sid;
				if (isset($seen[$k])) continue;
				$seen[$k] = true;
				$this->_addLive($people['editor'], (int) $r->uid, $yr, 1);
				$uids[(int) $r->uid] = true;
				if ($yr) $years[$yr] = true;
			}
		} catch (\Throwable $e) {
			$this->error = trim($this->error . ' Query editor gagal: ' . $e->getMessage());
		}

		// Resolve names/emails for live users, then re-key people by person key.
		$names = $this->_resolveUsers(array_keys($uids));
		foreach (['editor', 'reviewer'] as $roleKey) {
			$rekeyed = [];
			foreach ($people[$roleKey] as $uid => $entry) {
				$info = isset($names[$uid]) ? $names[$uid] : ['name' => 'User #' . $uid, 'email' => '', 'affiliation' => '', 'country' => ''];
				$pk = $this->_personKey($info['name'], $info['email']);
				if (!isset($rekeyed[$pk])) {
					$rekeyed[$pk] = ['name' => $info['name'], 'email' => $info['email'], 'affiliation' => '', 'country' => '', 'years' => [], 'baru' => false, 'lama' => false];
				}
				$rekeyed[$pk]['baru'] = true;
				if (($rekeyed[$pk]['affiliation'] ?? '') === '' && !empty($info['affiliation'])) $rekeyed[$pk]['affiliation'] = $info['affiliation'];
				if (($rekeyed[$pk]['country'] ?? '') === '' && !empty($info['country'])) $rekeyed[$pk]['country'] = $info['country'];
				foreach ($entry['years'] as $y => $n) {
					$rekeyed[$pk]['years'][$y] = (isset($rekeyed[$pk]['years'][$y]) ? $rekeyed[$pk]['years'][$y] : 0) + $n;
				}
			}
			$people[$roleKey] = $rekeyed;
		}

		// Merge old-OJS CSV.
		foreach ($this->_parseOldCsv($contextId) as $row) {
			$roleKey = $row['role'];
			if (!isset($people[$roleKey])) continue;
			$pk = $this->_personKey($row['name'], $row['email']);
			if (!isset($people[$roleKey][$pk])) {
				$people[$roleKey][$pk] = ['name' => $row['name'], 'email' => $row['email'], 'affiliation' => '', 'country' => '', 'years' => [], 'baru' => false, 'lama' => false];
			}
			$people[$roleKey][$pk]['lama'] = true;
			if ($row['email'] !== '' && $people[$roleKey][$pk]['email'] === '') $people[$roleKey][$pk]['email'] = $row['email'];
			if (($people[$roleKey][$pk]['affiliation'] ?? '') === '' && $row['affiliation'] !== '') $people[$roleKey][$pk]['affiliation'] = $row['affiliation'];
			if (($people[$roleKey][$pk]['country'] ?? '') === '' && $row['country'] !== '') $people[$roleKey][$pk]['country'] = $row['country'];
			$y = $row['year'];
			$people[$roleKey][$pk]['years'][$y] = (isset($people[$roleKey][$pk]['years'][$y]) ? $people[$roleKey][$pk]['years'][$y] : 0) + $row['count'];
			if ($y !== '') $years[$y] = true;
		}

		$yearList = array_keys($years);
		rsort($yearList);
		return ['people' => $people, 'years' => $yearList];
	}

	/**
	 * Convert a people dict into sorted table rows restricted to $yearsCols.
	 * @param $dict array
	 * @param $yearsCols array
	 * @return array rows
	 */
	protected function _tableRows($dict, $yearsCols) {
		$rows = [];
		foreach ($dict as $p) {
			$counts = [];
			$total = 0;
			foreach ($yearsCols as $y) {
				$n = isset($p['years'][$y]) ? (int) $p['years'][$y] : 0;
				$counts[$y] = $n;
				$total += $n;
			}
			if ($total <= 0) continue;
			$source = ($p['baru'] && $p['lama']) ? 'OJS baru + lama' : ($p['lama'] ? 'OJS lama' : 'OJS baru');
			$rows[] = [
				'name' => $p['name'], 'email' => $p['email'],
				'affiliation' => isset($p['affiliation']) ? $p['affiliation'] : '',
				'country' => isset($p['country']) ? $p['country'] : '',
				'source' => $source, 'counts' => $counts, 'total' => $total,
			];
		}
		usort($rows, function ($a, $b) {
			if ($b['total'] !== $a['total']) return $b['total'] - $a['total'];
			return strcasecmp($a['name'], $b['name']);
		});
		return $rows;
	}

	/**
	 * @param $dict array by reference
	 * @param $uid int
	 * @param $year string
	 * @param $n int
	 */
	protected function _addLive(&$dict, $uid, $year, $n) {
		if (!isset($dict[$uid])) $dict[$uid] = ['years' => []];
		$dict[$uid]['years'][$year] = (isset($dict[$uid]['years'][$year]) ? $dict[$uid]['years'][$year] : 0) + $n;
	}

	/**
	 * Year (YYYY) from a primary date, falling back to a secondary; '' if none.
	 * @param $d1 string|null
	 * @param $d2 string|null
	 * @return string
	 */
	protected function _yearOf($d1, $d2) {
		foreach ([$d1, $d2] as $d) {
			$d = (string) $d;
			if (strlen($d) >= 4 && ctype_digit(substr($d, 0, 4))) return substr($d, 0, 4);
		}
		return '';
	}

	/**
	 * Resolve user ids to name + email.
	 * @param $uids array of int
	 * @return array uid => ['name','email']
	 */
	protected function _resolveUsers($uids) {
		$out = [];
		$userDao = DAORegistry::getDAO('UserDAO');
		foreach ($uids as $uid) {
			$u = $userDao->getById((int) $uid);
			if (!$u) continue;
			$aff = '';
			if (method_exists($u, 'getLocalizedData')) $aff = (string) $u->getLocalizedData('affiliation');
			if ($aff === '' && method_exists($u, 'getLocalizedAffiliation')) $aff = (string) $u->getLocalizedAffiliation();
			$country = method_exists($u, 'getCountry') ? (string) $u->getCountry() : '';
			$out[(int) $uid] = [
				'name' => (string) $u->getFullName(),
				'email' => (string) $u->getEmail(),
				'affiliation' => $aff,
				'country' => $country,
			];
		}
		return $out;
	}

	/**
	 * Stable key to merge the same person across sources: email if present,
	 * else a normalised name.
	 * @param $name string
	 * @param $email string
	 * @return string
	 */
	protected function _personKey($name, $email) {
		$email = strtolower(trim((string) $email));
		if ($email !== '') return 'e:' . $email;
		$n = mb_strtolower(trim((string) $name));
		$n = preg_replace('/[^a-z0-9]+/', ' ', $n);
		return 'n:' . trim($n);
	}

	/**
	 * Parse the imported old-OJS CSV (role,name,email,year,count).
	 * @return array of ['role','name','email','year','count']
	 */
	protected function _parseOldCsv($contextId) {
		$raw = (string) self::$plugin->getSetting((int) $contextId, 'oldCsv');
		$raw = trim($raw);
		if ($raw === '') return [];
		$out = [];
		$lines = preg_split('/\r\n|\r|\n/', $raw);
		foreach ($lines as $line) {
			if (trim($line) === '') continue;
			$c = str_getcsv($line);
			$n = count($c);
			if ($n < 5) continue;
			$role = strtolower(trim($c[0]));
			if ($role === 'role') continue; // header
			if (strpos($role, 'review') !== false) $role = 'reviewer';
			elseif (strpos($role, 'edit') !== false) $role = 'editor';
			else continue;
			$name = trim($c[1]);
			$email = trim($c[2]);
			// Dua format didukung:
			//  5 kolom: role,name,email,year,count
			//  7 kolom: role,name,email,affiliation,country,year,count
			$affiliation = '';
			$country = '';
			if ($n >= 7) { $affiliation = trim($c[3]); $country = trim($c[4]); }
			$year = trim($c[$n - 2]);
			$count = (int) trim($c[$n - 1]);
			if ($count <= 0) $count = 1;
			if ($name === '' && $email === '') continue;
			$out[] = [
				'role' => $role, 'name' => ($name !== '' ? $name : $email), 'email' => $email,
				'affiliation' => $affiliation, 'country' => $country, 'year' => $year, 'count' => $count,
			];
		}
		return $out;
	}

	/**
	 * Stream the recap as a CSV download.
	 */
	protected function _downloadCsv($context, $selectedYear, $yearsCols, $editors, $reviewers) {
		$fname = 'rekap-kontributor-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $context->getPath())
			. ($selectedYear !== '' ? '-' . $selectedYear : '') . '.csv';
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $fname . '"');
		$out = fopen('php://output', 'w');
		fprintf($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
		$head = array_merge(['Peran', 'Nama', 'Email', 'Afiliasi', 'Negara', 'Sumber'], $yearsCols, ['Total']);
		fputcsv($out, $head);
		foreach ([['editor', $editors], ['reviewer', $reviewers]] as $pair) {
			list($roleLabel, $rows) = $pair;
			foreach ($rows as $r) {
				$line = [$roleLabel, $r['name'], $r['email'], $r['affiliation'], $r['country'], $r['source']];
				foreach ($yearsCols as $y) $line[] = $r['counts'][$y];
				$line[] = $r['total'];
				fputcsv($out, $line);
			}
		}
		fclose($out);
		exit;
	}
}
