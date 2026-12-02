<?php

/**
 * @file plugins/generic/cheesaEditorCertificate/pages/EditorCertHandler.inc.php
 *
 * Halaman /index.php/<jurnal>/cheesaeditorcert
 *  - index        : kelola (editor utama) — daftar artikel + editor yang ditugaskan, tombol approve
 *  - mine         : dokumen milik sendiri (editor / section editor)
 *  - approve      : POST, editor utama menyetujui (submissionId, userId)
 *  - unapprove    : POST, batalkan persetujuan
 *  - savesettings : POST, simpan kop & penanda tangan
 *  - doc          : tampilkan dokumen siap cetak (Surat Tugas / Certificate)
 */

import('classes.handler.Handler');

use Illuminate\Database\Capsule\Manager as Capsule;

class EditorCertHandler extends Handler {

	/** @var CheesaEditorCertificatePlugin */
	public static $plugin;

	const PER_PAGE = 25;

	// role_id OJS: 16 = Journal editor (Manager), 17 = Section editor
	const R_EDITOR = 16;
	const R_SECTION = 17;

	const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

	/** Zona waktu untuk format tanggal (diisi dari pengaturan saat doc()/verify()). */
	private $tzName = 'Asia/Jakarta';

	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment(
			[ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR],
			['index', 'mine', 'approve', 'unapprove', 'savesettings', 'doc']
		);
	}

	public function authorize($request, &$args, $roleAssignments) {
		// "verify" & "menu" bersifat publik (tanpa login) — lewati semua kebijakan.
		if (in_array($request->getRequestedOp(), ['verify', 'menu'], true)) {
			return true;
		}
		import('lib.pkp.classes.security.authorization.ContextAccessPolicy');
		$this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	/* ------------------------------------------------------------------ util */

	private function cid($request) { $c = $request->getContext(); return $c ? (int) $c->getId() : 0; }

	private function tanggalID($ts = null) {
		$ts = $ts ?: time();
		$tz = $this->tzName ?: 'Asia/Jakarta';
		try {
			$d = new DateTime('@' . (int) $ts);
			$d->setTimezone(new DateTimeZone($tz));
		} catch (\Throwable $e) {
			$d = new DateTime('@' . (int) $ts);
		}
		return (int) $d->format('j') . ' ' . self::BULAN[(int) $d->format('n')] . ' ' . $d->format('Y');
	}

	private function roleLabel($roleId) { return ((int) $roleId === self::R_SECTION) ? 'Section Editor' : 'Editor'; }

	/** Kode verifikasi berformat EC-<tahun>-XXXX-XXXX-XXXX (tanpa huruf/angka ambigu). */
	private function makeCode() {
		$al = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$seg = function () use ($al) { $s = ''; for ($i = 0; $i < 4; $i++) $s .= $al[random_int(0, strlen($al) - 1)]; return $s; };
		return 'EC-' . date('Y') . '-' . $seg() . '-' . $seg() . '-' . $seg();
	}

	/** Nama negara dari kode ISO (ringkas; selain daftar ini tampil kodenya). */
	private function countryName($code) {
		$code = strtoupper((string) $code);
		static $map = [
			'ID' => 'Indonesia', 'MY' => 'Malaysia', 'SG' => 'Singapura', 'TH' => 'Thailand', 'PH' => 'Filipina',
			'VN' => 'Vietnam', 'IN' => 'India', 'PK' => 'Pakistan', 'BD' => 'Bangladesh', 'JP' => 'Jepang',
			'CN' => 'Tiongkok', 'KR' => 'Korea Selatan', 'TW' => 'Taiwan', 'AU' => 'Australia', 'GB' => 'United Kingdom',
			'US' => 'United States', 'DE' => 'Germany', 'FR' => 'France', 'NL' => 'Netherlands', 'IT' => 'Italy',
			'ES' => 'Spain', 'TR' => 'Türkiye', 'EG' => 'Egypt', 'SA' => 'Saudi Arabia', 'IR' => 'Iran',
			'IQ' => 'Iraq', 'NG' => 'Nigeria', 'ZA' => 'South Africa', 'BR' => 'Brazil', 'CA' => 'Canada',
		];
		return $map[$code] ?? ($code ?: '-');
	}

	/** Objek User (cache per permintaan). */
	private function user($userId) {
		static $cache = [];
		$userId = (int) $userId;
		if (!isset($cache[$userId])) $cache[$userId] = DAORegistry::getDAO('UserDAO')->getById($userId);
		return $cache[$userId];
	}

	/** Info editor yang ditampilkan di dokumen & daftar. */
	private function editorInfo($userId) {
		$u = $this->user($userId);
		if (!$u) return ['id' => (int) $userId, 'name' => '(pengguna #' . (int) $userId . ')', 'affiliation' => '', 'country' => '', 'countryName' => '', 'isID' => false, 'instansi' => ''];
		$country = (string) $u->getCountry();
		$aff = (string) $u->getLocalizedData('affiliation');
		$cn = $this->countryName($country);
		$instansi = trim($aff . ($cn && $cn !== '-' ? ($aff ? ', ' : '') . $cn : ''));
		return [
			'id' => (int) $userId,
			'name' => (string) $u->getFullName(),
			'affiliation' => $aff,
			'country' => $country,
			'countryName' => $cn,
			'isID' => strtoupper($country) === 'ID',
			'instansi' => $instansi,
		];
	}

	/** Judul artikel (locale utama, jika kosong ambil yang ada). */
	private function titles(array $submissionIds, $primaryLocale) {
		if (!$submissionIds) return [];
		$rows = Capsule::table('submissions as s')
			->join('publication_settings as ps', function ($j) {
				$j->on('ps.publication_id', '=', 's.current_publication_id');
			})
			->whereIn('s.submission_id', $submissionIds)
			->where('ps.setting_name', 'title')
			->get(['s.submission_id', 'ps.locale', 'ps.setting_value']);
		$out = [];
		foreach ($rows as $r) {
			$sid = (int) $r->submission_id;
			if (!isset($out[$sid]) || $r->locale === $primaryLocale) $out[$sid] = (string) $r->setting_value;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ halaman kelola (editor utama) */

	public function index($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$this->setupTemplate($request);
		$cid = $this->cid($request);
		$context = $request->getContext();

		if (!$plugin->isApprover($request)) {
			// bukan editor utama -> arahkan ke dokumen sendiri
			return $request->redirectUrl($plugin->pageUrl($request, 'mine'));
		}

		$q = trim((string) $request->getUserVar('q'));
		$page = max(1, (int) $request->getUserVar('p'));

		// daftar penugasan editor & section editor di jurnal ini
		$aq = Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->join('submissions as s', 's.submission_id', '=', 'sa.submission_id')
			->where('ug.context_id', $cid)
			->where('s.context_id', $cid)
			->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
			->get(['sa.submission_id', 'sa.user_id', 'ug.role_id']);

		$bySub = [];
		foreach ($aq as $r) {
			$sid = (int) $r->submission_id;
			$bySub[$sid][(int) $r->user_id] = (int) $r->role_id; // dedup per (sub,user)
		}

		$allIds = array_keys($bySub);
		rsort($allIds);
		$titles = $this->titles($allIds, $context->getPrimaryLocale());

		// filter pencarian
		if ($q !== '') {
			$needle = mb_strtolower($q);
			$allIds = array_values(array_filter($allIds, function ($sid) use ($needle, $titles) {
				if ((string) $sid === $needle) return true;
				return mb_strpos(mb_strtolower($titles[$sid] ?? ''), $needle) !== false;
			}));
		}

		$total = count($allIds);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $pages);
		$slice = array_slice($allIds, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

		$approvals = $plugin->approvals($cid);
		$rows = [];
		foreach ($slice as $sid) {
			$editors = [];
			foreach ($bySub[$sid] as $uid => $roleId) {
				$info = $this->editorInfo($uid);
				$key = $sid . ':' . $uid;
				$ap = $approvals[$key] ?? null;
				$editors[] = [
					'userId' => $uid,
					'name' => $info['name'],
					'role' => $this->roleLabel($roleId),
					'country' => $info['country'],
					'countryName' => $info['countryName'],
					'isID' => $info['isID'],
					'docType' => $info['isID'] ? 'Surat Tugas' : 'Certificate',
					'approved' => $ap ? true : false,
					'no' => $ap['no'] ?? '',
					'docUrl' => $plugin->pageUrl($request, 'doc', ['submissionId' => $sid, 'userId' => $uid]),
				];
			}
			usort($editors, function ($a, $b) { return strcmp($a['name'], $b['name']); });
			$rows[] = ['id' => $sid, 'title' => $titles[$sid] ?? ('Artikel #' . $sid), 'editors' => $editors];
		}

		$tm->assign(array_merge($this->common($request), [
			'ecMode' => 'manage',
			'ecRows' => $rows,
			'ecQ' => $q,
			'ecPage' => $page,
			'ecPages' => $pages,
			'ecTotal' => $total,
			'ecApproveUrl' => $plugin->pageUrl($request, 'approve'),
			'ecUnapproveUrl' => $plugin->pageUrl($request, 'unapprove'),
			'ecSaveSettingsUrl' => $plugin->pageUrl($request, 'savesettings'),
			'ecFlash' => $this->popFlash($request),
		]));
		$tm->assign($this->settingVars($cid));
		return $tm->display($plugin->getTemplateResource('manage.tpl'));
	}

	/* ------------------------------------------------------------------ dokumen milik sendiri */

	public function mine($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$this->setupTemplate($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$me = (int) $request->getUser()->getId();

		$aq = Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->join('submissions as s', 's.submission_id', '=', 'sa.submission_id')
			->where('ug.context_id', $cid)
			->where('s.context_id', $cid)
			->where('sa.user_id', $me)
			->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
			->get(['sa.submission_id', 'ug.role_id']);

		$subRole = [];
		foreach ($aq as $r) $subRole[(int) $r->submission_id] = (int) $r->role_id;
		$ids = array_keys($subRole);
		rsort($ids);
		$titles = $this->titles($ids, $context->getPrimaryLocale());
		$approvals = $plugin->approvals($cid);

		$rows = [];
		foreach ($ids as $sid) {
			$key = $sid . ':' . $me;
			$ap = $approvals[$key] ?? null;
			$info = $this->editorInfo($me);
			$rows[] = [
				'id' => $sid,
				'title' => $titles[$sid] ?? ('Artikel #' . $sid),
				'role' => $this->roleLabel($subRole[$sid]),
				'docType' => $info['isID'] ? 'Surat Tugas' : 'Certificate',
				'approved' => $ap ? true : false,
				'no' => $ap['no'] ?? '',
				'docUrl' => $plugin->pageUrl($request, 'doc', ['submissionId' => $sid, 'userId' => $me]),
			];
		}

		$tm->assign(array_merge($this->common($request), [
			'ecMode' => 'mine',
			'ecRows' => $rows,
			'ecMyName' => $request->getUser()->getFullName(),
		]));
		return $tm->display($plugin->getTemplateResource('mine.tpl'));
	}

	/* ------------------------------------------------------------------ approve / unapprove */

	public function approve($args, $request) { return $this->toggleApprove($request, true); }
	public function unapprove($args, $request) { return $this->toggleApprove($request, false); }

	private function toggleApprove($request, $on) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Permintaan tidak sah.');
			if (!$plugin->isApprover($request)) throw new Exception('Hanya editor utama yang bisa menyetujui.');
			$sid = (int) $request->getUserVar('submissionId');
			$uid = (int) $request->getUserVar('userId');
			if (!$sid || !$uid) throw new Exception('Data tidak lengkap.');
			if (!$this->isAssignedEditor($cid, $sid, $uid)) throw new Exception('Pengguna ini bukan editor artikel tersebut.');
			if ($on) {
				$no = $this->makeNumber($cid, $sid, $uid);
				$code = $this->makeCode();
				$plugin->setApproval($cid, $sid, $uid, ['by' => $request->getUser()->getUsername(), 'at' => date('Y-m-d H:i:s'), 'ts' => time(), 'no' => $no, 'code' => $code]);
				$ok = 'Disetujui. Nomor: ' . $no;
			} else {
				$plugin->setApproval($cid, $sid, $uid, null);
				$ok = 'Persetujuan dibatalkan.';
			}
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$request->getSession()->setSessionVar('cheesaEcFlash', json_encode(['ok' => $ok, 'err' => $err]));
		return $request->redirectUrl($plugin->pageUrl($request));
	}

	private function isAssignedEditor($cid, $sid, $uid) {
		return Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->where('sa.submission_id', $sid)->where('sa.user_id', $uid)
			->where('ug.context_id', $cid)->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
			->exists();
	}

	/** Nomor surat stabil, dibuat saat approve. {articleId} {seq} {year} {userId} */
	private function makeNumber($cid, $sid, $uid) {
		$fmt = (string) self::$plugin->conf($cid, 'numFormat', 'ART/{articleId}/{seq}/CHEESA/{year}');
		// seq = urutan editor dalam artikel (berdasar user_id menaik), 1-based
		$uids = Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->where('sa.submission_id', $sid)->where('ug.context_id', $cid)
			->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
			->distinct()->orderBy('sa.user_id')->pluck('sa.user_id')->all();
		$seq = array_search((int) $uid, array_map('intval', $uids));
		$seq = ($seq === false) ? 1 : ($seq + 1);
		return strtr($fmt, [
			'{articleId}' => $sid,
			'{seq}' => $seq,
			'{year}' => date('Y'),
			'{userId}' => $uid,
		]);
	}

	/* ------------------------------------------------------------------ pengaturan */

	public function savesettings($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$ok = ''; $err = '';
		try {
			if (!$request->checkCSRF()) throw new Exception('Permintaan tidak sah.');
			if (!$plugin->isApprover($request)) throw new Exception('Hanya editor utama yang bisa mengubah pengaturan.');
			foreach (['sigName', 'sigNidn', 'sigJabatan', 'kota', 'numFormat', 'logoUrl', 'signatureUrl', 'kop', 'certTitle', 'certIntro', 'certBody', 'timezone', 'reviewerVerifyUrl'] as $k) {
				$plugin->updateSetting($cid, $k, (string) $request->getUserVar($k), 'string');
			}
			// unggah gambar (logo & tanda tangan) -> simpan ke public files jurnal
			$upLogo = $this->saveUpload($request, $cid, 'logoFile', 'cheesaEcLogo');
			if ($upLogo) $plugin->updateSetting($cid, 'logoUrl', $upLogo, 'string');
			$upSig = $this->saveUpload($request, $cid, 'signatureFile', 'cheesaEcSign');
			if ($upSig) $plugin->updateSetting($cid, 'signatureUrl', $upSig, 'string');
			$ok = 'Pengaturan disimpan.' . (($upLogo || $upSig) ? ' Gambar terunggah.' : '');
		} catch (\Throwable $e) { $err = $e->getMessage(); }
		$request->getSession()->setSessionVar('cheesaEcFlash', json_encode(['ok' => $ok, 'err' => $err]));
		return $request->redirectUrl($plugin->pageUrl($request));
	}

	/** Simpan gambar terunggah ke public files jurnal; kembalikan URL publiknya, atau '' bila tidak ada. */
	private function saveUpload($request, $cid, $field, $baseName) {
		if (empty($_FILES[$field]) || !is_uploaded_file($_FILES[$field]['tmp_name'] ?? '')) return '';
		import('classes.file.PublicFileManager');
		$pfm = new PublicFileManager();
		$ext = $pfm->getImageExtension($_FILES[$field]['type']); // .png/.jpe/.jpg/.gif/.svg atau false
		if (!$ext) throw new Exception('Berkas harus berupa gambar (PNG/JPG/GIF/SVG).');
		$name = $baseName . $ext;
		if (!$pfm->copyContextFile($cid, $_FILES[$field]['tmp_name'], $name)) throw new Exception('Gagal menyimpan gambar.');
		return $request->getBaseUrl() . '/' . $pfm->getContextFilesPath($cid) . '/' . $name . '?v=' . time();
	}

	private function settingVars($cid) {
		$c = self::$plugin;
		return [
			'ecSigName' => $c->conf($cid, 'sigName', 'Mohammad Arfi Setiawan'),
			'ecSigNidn' => $c->conf($cid, 'sigNidn', '0723049102'),
			'ecSigJabatan' => $c->conf($cid, 'sigJabatan', 'Editor in Chief'),
			'ecKota' => $c->conf($cid, 'kota', 'Madiun'),
			'ecTimezone' => $c->conf($cid, 'timezone', 'Asia/Jakarta'),
			'ecNumFormat' => $c->conf($cid, 'numFormat', 'ART/{articleId}/{seq}/CHEESA/{year}'),
			'ecLogoUrl' => $c->conf($cid, 'logoUrl', ''),
			'ecSignatureUrl' => $c->conf($cid, 'signatureUrl', ''),
			'ecKop' => $c->conf($cid, 'kop', $this->defaultKop()),
			'ecCertTitle' => $c->conf($cid, 'certTitle', 'CERTIFICATE OF APPRECIATION'),
			'ecCertIntro' => $c->conf($cid, 'certIntro', 'This certificate is proudly presented to'),
			'ecCertBody' => $c->conf($cid, 'certBody', 'in sincere appreciation and acknowledgment of the valuable contribution and dedication as {role} for the article entitled'),
			'ecReviewerVerifyUrl' => $c->conf($cid, 'reviewerVerifyUrl', ''),
		];
	}

	private function defaultKop() {
		return "KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI\nUNIVERSITAS PGRI MADIUN\nPROGRAM STUDI TEKNIK KIMIA\nCHEESA: CHEMICAL ENGINEERING RESEARCH ARTICLES\nSekretariat: Jl Auri No 14-16 Kartoharjo Kota Madiun\nEmail: cheesa@unipma.ac.id";
	}

	/* ------------------------------------------------------------------ dokumen siap cetak */

	public function doc($args, $request) {
		$plugin = self::$plugin;
		$cid = $this->cid($request);
		$sid = (int) $request->getUserVar('submissionId');
		$uid = (int) $request->getUserVar('userId');
		$me = (int) $request->getUser()->getId();
		$isApprover = $plugin->isApprover($request);

		$this->tzName = (string) $plugin->conf($cid, 'timezone', 'Asia/Jakarta');
		if (!$sid || !$uid) return $request->redirectUrl($plugin->pageUrl($request, 'mine'));
		if (!$isApprover && $uid !== $me) return $request->redirectUrl($plugin->pageUrl($request, 'mine'));
		if (!$this->isAssignedEditor($cid, $sid, $uid)) return $request->redirectUrl($plugin->pageUrl($request, 'mine'));

		$approvals = $plugin->approvals($cid);
		$ap = $approvals[$sid . ':' . $uid] ?? null;
		if (!$ap && !$isApprover) {
			// editor belum di-approve: tidak boleh melihat
			$request->getSession()->setSessionVar('cheesaEcFlash', json_encode(['ok' => '', 'err' => 'Dokumen belum disetujui editor utama.']));
			return $request->redirectUrl($plugin->pageUrl($request, 'mine'));
		}

		$context = $request->getContext();
		$info = $this->editorInfo($uid);
		$roleId = (int) Capsule::table('stage_assignments as sa')
			->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
			->where('sa.submission_id', $sid)->where('sa.user_id', $uid)
			->where('ug.context_id', $cid)->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
			->orderByRaw("CASE WHEN ug.role_id = " . self::R_EDITOR . " THEN 0 ELSE 1 END")
			->value('ug.role_id');
		$titles = $this->titles([$sid], $context->getPrimaryLocale());

		$no = $ap['no'] ?? $this->makeNumber($cid, $sid, $uid); // pratinjau bila belum approve (hanya approver)
		$ts = isset($ap['ts']) ? (int) $ap['ts'] : time();

		// kode verifikasi: buat/upgrade ke format EC-<tahun>-XXXX-XXXX-XXXX
		// (persetujuan lama berformat heksadesimal otomatis diperbarui).
		$code = '';
		if ($ap) {
			$code = (string) ($ap['code'] ?? '');
			if ($code === '' || strpos($code, 'EC-') !== 0) {
				$code = $this->makeCode();
				$ap['code'] = $code;
				$plugin->setApproval($cid, $sid, $uid, $ap);
			}
		}
		$verifyUrl = $request->getDispatcher()->url($request, ROUTE_PAGE, null, CheesaEditorCertificatePlugin::PAGE, 'verify');

		$tm = TemplateManager::getManager($request);
		$tm->assign(array_merge($this->settingVars($cid), [
			'docBackUrl' => $isApprover ? $plugin->pageUrl($request) : $plugin->pageUrl($request, 'mine'),
			'docIsID' => $info['isID'],
			'docNo' => $no,
			'docDraft' => $ap ? false : true,
			'docKota' => $plugin->conf($cid, 'kota', 'Madiun'),
			'docTanggal' => $this->tanggalID($ts),
			'docEditorName' => $info['name'],
			'docInstansi' => $info['instansi'],
			'docCountryName' => $info['countryName'],
			'docRole' => $this->roleLabel($roleId),
			'docTitle' => $titles[$sid] ?? ('Artikel #' . $sid),
			'docJournal' => $context->getLocalizedName(),
			'docCertBody' => str_replace('{role}', $this->roleLabel($roleId), (string) $plugin->conf($cid, 'certBody', 'in sincere appreciation and acknowledgment of the valuable contribution and dedication as {role} for the article entitled')),
			'docCode' => $code,
			'docVerifyUrl' => $verifyUrl,
			'docVerifyFull' => $code ? ($verifyUrl . '?code=' . $code) : '',
		]));
		// kop sebagai array baris + kelas gaya (dihitung di sini, bukan di template)
		$kopLines = [];
		foreach (explode("\n", (string) $plugin->conf($cid, 'kop', $this->defaultKop())) as $ln) {
			$ln = trim($ln);
			if ($ln === '') continue;
			$cls = '';
			if (stripos($ln, 'CHEESA:') !== false) $cls = 'big';
			elseif (stripos($ln, 'Sekretariat') === 0 || stripos($ln, 'Email') === 0) $cls = 'sm';
			$kopLines[] = ['text' => $ln, 'cls' => $cls];
		}
		$tm->assign('docKopLines', $kopLines);
		return $tm->display($plugin->getTemplateResource('doc.tpl'));
	}

	/* ------------------------------------------------------------------ halaman hub (publik) */

	public function menu($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		$cid = $this->cid($request);
		$context = $request->getContext();
		$d = $request->getDispatcher();

		$reviewerUrl = (string) $plugin->conf($cid, 'reviewerVerifyUrl', '');
		if ($reviewerUrl === '') $reviewerUrl = $d->url($request, ROUTE_PAGE, null, 'certificate', 'verify');
		$editorUrl = $d->url($request, ROUTE_PAGE, null, CheesaEditorCertificatePlugin::PAGE, 'verify');

		$tm->assign([
			'ecJournal' => $context ? $context->getLocalizedName() : '',
			'ecReviewerUrl' => $reviewerUrl,
			'ecEditorUrl' => $editorUrl,
		]);
		return $tm->display($plugin->getTemplateResource('hub.tpl'));
	}

	/* ------------------------------------------------------------------ verifikasi publik */

	public function verify($args, $request) {
		$plugin = self::$plugin;
		$tm = TemplateManager::getManager($request);
		// CATATAN: jangan panggil setupTemplate() di sini — halaman publik tanpa login.
		$cid = $this->cid($request);
		$context = $request->getContext();
		$this->tzName = (string) $plugin->conf($cid, 'timezone', 'Asia/Jakarta');
		$primaryLocale = $context ? $context->getPrimaryLocale() : AppLocale::getLocale();
		$code = strtoupper(trim((string) $request->getUserVar('code')));
		$code = preg_replace('/\s+/', '', $code);

		$result = null;
		if ($code !== '' && preg_match('/^[A-Z0-9\-]{6,40}$/', $code)) {
			foreach ($plugin->approvals($cid) as $key => $ap) {
				if (empty($ap['code']) || !hash_equals(strtoupper((string) $ap['code']), $code)) continue;
				$parts = explode(':', $key);
				$sid = (int) ($parts[0] ?? 0); $uid = (int) ($parts[1] ?? 0);
				if (!$sid || !$uid || !$this->isAssignedEditor($cid, $sid, $uid)) break;
				$info = $this->editorInfo($uid);
				$roleId = (int) Capsule::table('stage_assignments as sa')
					->join('user_groups as ug', 'ug.user_group_id', '=', 'sa.user_group_id')
					->where('sa.submission_id', $sid)->where('sa.user_id', $uid)
					->where('ug.context_id', $cid)->whereIn('ug.role_id', [self::R_EDITOR, self::R_SECTION])
					->orderByRaw("CASE WHEN ug.role_id = " . self::R_EDITOR . " THEN 0 ELSE 1 END")
					->value('ug.role_id');
				$titles = $this->titles([$sid], $primaryLocale);
				$result = [
					'valid' => true,
					'no' => $ap['no'] ?? '',
					'name' => $info['name'],
					'instansi' => $info['instansi'],
					'role' => $this->roleLabel($roleId),
					'docType' => $info['isID'] ? 'Surat Tugas' : 'Certificate of Appreciation',
					'title' => $titles[$sid] ?? ('Artikel #' . $sid),
					'date' => $this->tanggalID(isset($ap['ts']) ? (int) $ap['ts'] : null),
				];
				break;
			}
		}

		$tm->assign([
			'ecJournal' => $context ? $context->getLocalizedName() : '',
			'ecCode' => $code,
			'ecResult' => $result,
			'ecSubmitted' => $code !== '',
			'ecVerifyUrl' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, CheesaEditorCertificatePlugin::PAGE, 'verify'),
			'ecCapA' => $capA = random_int(2, 9),
			'ecCapB' => $capB = random_int(2, 9),
			'ecCapSum' => $capA + $capB,
			'ecYear' => date('Y'),
		]);
		return $tm->display($plugin->getTemplateResource('verify.tpl'));
	}

	/* ------------------------------------------------------------------ umum */

	private function common($request) {
		$d = $request->getDispatcher();
		return [
			'ecJournal' => $request->getContext() ? $request->getContext()->getLocalizedName() : '',
			'ecDashUrl' => $d->url($request, ROUTE_PAGE, null, 'submissions'),
			'ecMineUrl' => self::$plugin->pageUrl($request, 'mine'),
			'ecManageUrl' => self::$plugin->pageUrl($request),
			'ecIsApprover' => self::$plugin->isApprover($request),
		];
	}

	private function popFlash($request) {
		$s = $request->getSession();
		$f = (string) $s->getSessionVar('cheesaEcFlash');
		$s->unsetSessionVar('cheesaEcFlash');
		return $f ? json_decode($f, true) : null;
	}

	public function setupTemplate($request) {
		parent::setupTemplate($request);
	}
}
