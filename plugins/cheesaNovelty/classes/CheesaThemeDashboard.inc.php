<?php

/**
 * CheesaThemeDashboard — dashboard satu halaman untuk CHEESA Theme (OJS 3.3).
 *
 * Dibuka lewat aksi "manage" pada daftar plugin OJS, jadi hak aksesnya mengikuti OJS:
 * hanya Journal Manager / Journal Editor (peran yang sama) dan Site Admin yang juga manajer jurnal ini.
 *
 * Nama nilai:
 *   chXxx        opsi tema (sama dengan Appearance > Theme) atau data tambahan dashboard (EXTRAS)
 *   hero.xxx     pengaturan hero (classes/CheesaThemeHero.inc.php)
 *   w.xxx        pengaturan widget sidebar (classes/widgets/CheesaWidgets.inc.php)
 *   cb.xxx       isi blok buatan sendiri (classes/CheesaThemeBlocks.inc.php)
 *   ctx.NAMA     isian Appearance > Setup / Advanced milik jurnal (lihat CTX), bahasa utama;
 *                ctx.NAMA@id_ID = bahasa lain, ctx.NAMA.alt = teks alternatif gambar
 */
class CheesaThemeDashboard {

	/** Data yang hanya diatur dari dashboard (tidak muncul di Appearance > Theme). */
	const EXTRAS = [
		'chFont' => 'inter',
		'chHero' => 'off',
		'chHomeCols' => '',        // kolom beranda: nama blok kiri | nama blok kanan
		'chQuick' => 'on',         // panel tombol cepat buatan tema, dipakai selama blok Quick Actions tidak dipasang
		'chFooterBg' => '',
		'chFooterLine' => '',
		'chBoard' => '[]',
		'chBoardTeam' => 'off',
		'chBoardPage' => '',       // alamat halaman yang isinya diganti kartu editor
		'chReviewers' => '[]',
		'chReviewersPage' => '',   // alamat halaman yang isinya diganti kartu reviewer
		'chBoardHome' => 'off',
		'chBoardHomeCount' => '4',
		'chBoardTitle' => 'Editorial Board',
		'chCustomCss' => '',
		// halaman /rankings (widget Most Accessed memakai hitungan yang sama)
		'chRank' => 'on', 'chRankLayout' => 'table', 'chRankTitle' => 'Article Rankings', 'chRankIntro' => '', 'chRankTabs' => 'views,downloads,total,rising',
		'chRankBy' => 'views', 'chRankPeriod' => 'all', 'chRankCount' => '20', 'chRankFilters' => 'on',
		// Editorial Pick di beranda
		'chPick' => 'off', 'chPickTitle' => 'Editorial Pick', 'chPickFrom' => 'manual', 'chPicks' => '', 'chPickView' => 'slider', 'chPickCount' => '6', 'chPickPos' => 'index',
		// kotak angka jurnal di beranda, dari statistik editorial OJS
		'chFig' => 'off', 'chFigPeriod' => 'last', 'chFigShow' => 'declineRate,acceptanceRate,daysToAccept,daysToReject,daysToDecision', 'chFigOwn' => '',
	];

	/** Isian EXTRAS yang hanya boleh berisi salah satu pilihan. */
	const CHOICES = ['chRankLayout' => CheesaArticles::LAYOUTS, 'chRankBy' => ['views', 'downloads', 'total', 'rising'], 'chRankPeriod' => ['all', '12', 'year', '30', 'month'], 'chRankCount' => ['10', '20', '50'],
		'chPickFrom' => ['manual', 'latest', 'read'], 'chPickView' => ['slider', 'grid'], 'chPickPos' => ['index', 'info', 'news', 'issue'], 'chFigPeriod' => ['last', '12', 'year', 'all']];

	/** Isian Appearance > Setup dan Advanced, Website > Setup, dan Journal > Masthead. Disimpan di tempat yang sama dengan OJS. */
	const CTX = [
		'pageHeaderLogoImage' => 'image',
		'journalThumbnail' => 'image',
		'homepageImage' => 'image',
		'favicon' => 'image',
		'pageFooter' => 'html',
		'additionalHomeContent' => 'html',
		'sidebar' => 'blocks',
		'styleSheet' => 'css',
		// identitas jurnal
		'name' => 'text', 'acronym' => 'text', 'description' => 'html', 'about' => 'html',
		'onlineIssn' => 'plain', 'printIssn' => 'plain', 'publisherInstitution' => 'plain', 'publisherUrl' => 'plain',
		// Website > Setup
		'readerInformation' => 'html', 'authorInformation' => 'html', 'librarianInformation' => 'html', 'privacyStatement' => 'html',
		'enableAnnouncements' => 'bool', 'announcementsIntroduction' => 'html', 'numAnnouncementsHomepage' => 'int',
		'itemsPerPage' => 'int', 'numPageLinks' => 'int',
		'dateFormatLong' => 'text', 'dateFormatShort' => 'text', 'timeFormat' => 'text', 'datetimeFormatLong' => 'text', 'datetimeFormatShort' => 'text',
	];
	const CTX_LANG = ['image', 'html', 'text'];   // jenis yang diisi per bahasa

	/** Kode milik plugin Custom Header (bila terpasang). */
	const CODE = ['code.header' => 'content', 'code.footer' => 'footerContent'];
	private function headerPlugin($cid) {
		$p = PluginRegistry::getPlugin('generic', 'customheaderplugin');
		return $p && $p->getEnabled($cid) ? $p : null;
	}

	/** Kolom pengaturan plugin OJS hanya memuat 64 KB. Daftar panjang dipadatkan; isi yang tetap terlalu panjang ditolak, bukan terpotong. */
	const MAX_SETTING = 64000;
	public static function pack($v) { return strlen($v) > 30000 ? 'gz:' . base64_encode(gzcompress($v, 9)) : $v; }
	public static function unpack($v) {
		if (strncmp((string) $v, 'gz:', 3)) return (string) $v;
		$x = @gzuncompress((string) base64_decode(substr($v, 3)));
		return $x === false ? '' : $x;
	}

	const FONTS = [
		'inter' => ['Inter (default)', '', ''],
		'poppins' => ['Poppins', 'Poppins:wght@400;500;600;700', "'Poppins'"],
		'source' => ['Source Sans 3', 'Source+Sans+3:wght@400;500;600;700', "'Source Sans 3'"],
		'nunito' => ['Nunito Sans', 'Nunito+Sans:wght@400;600;700;800', "'Nunito Sans'"],
		'roboto' => ['Roboto', 'Roboto:wght@400;500;700', "'Roboto'"],
		'system' => ['Device font (lightest)', '', "system-ui, -apple-system, 'Segoe UI'"],
	];

	/** Halaman inti OJS: tidak boleh ditimpa halaman statis. */
	const RESERVED = ['index', 'about', 'admin', 'announcement', 'api', 'article', 'authordashboard', 'catalog', 'cheesapanel', 'citationstylelanguage',
		'copyeditor', 'decision', 'gateway', 'help', 'information', 'install', 'issue', 'login', 'management', 'manageissues', 'manager', 'navigationmenu',
		'notification', 'oai', 'orcidapi', 'pages', 'payment', 'payments', 'preprints', 'rankings', 'reviewer', 'rt', 'search', 'sitemap', 'stats', 'submission', 'submissions',
		'subscriptions', 'user', 'workflow'];

	const MAX_IMAGE = 1500000;

	/** @var CheesaNoveltyThemePlugin */
	private $theme;

	public function __construct($theme) { $this->theme = $theme; }

	/* ================================================================
	 * Permintaan
	 * ================================================================ */

	public static function url($request, $theme, $verb = 'dashboard') {
		return $request->getDispatcher()->url($request, ROUTE_COMPONENT, null, 'grid.settings.plugins.SettingsPluginGridHandler', 'manage', null,
			['category' => 'themes', 'plugin' => $theme->getName(), 'verb' => $verb]);
	}

	/**
	 * Hanya Journal Manager dan Journal Editor di jurnal yang sedang dibuka. Production Editor juga berperan 16 di OJS,
	 * jadi yang diperiksa adalah kelompok penggunanya, bukan hanya perannya. Nama kelompok boleh diganti di OJS.
	 */
	public static function canUse($request) { return self::access($request) === 'yes'; }
	/** Setingkat manajer di OJS, tetapi bukan Journal Manager / Journal Editor. */
	public static function isOther($request) { return self::access($request) === 'other'; }
	private static function access($request) {
		static $memo = [];
		$u = $request->getUser(); $c = $request->getContext();
		if (!$u || !$c || !$u->hasRole([16], (int) $c->getId())) return '';
		$k = $u->getId() . '-' . $c->getId();
		if (isset($memo[$k])) return $memo[$k];
		$ok = ['default.groups.name.manager', 'default.groups.name.editor']; $known = false; $mine = false;
		$dao = DAORegistry::getDAO('UserGroupDAO'); $own = [];
		$r = $dao->getByUserId($u->getId(), $c->getId());
		while ($g = $r->next()) $own[(int) $g->getId()] = 1;
		$r = $dao->getByContextId($c->getId());
		while ($g = $r->next()) if ((int) $g->getRoleId() === 16 && in_array($g->getData('nameLocaleKey'), $ok, true)) { $known = true; if (isset($own[(int) $g->getId()])) $mine = true; }
		return $memo[$k] = $mine || !$known ? 'yes' : 'other';   // jurnal tanpa kelompok bawaan OJS: pakai peran saja
	}

	/** Dipanggil dari ThemePlugin::manage(). Selalu mengakhiri permintaan. */
	public function handle($request) {
		$verb = (string) $request->getUserVar('verb');
		if ($verb === 'dashboard') $this->page($request);
		if (!self::canUse($request)) $this->json(['ok' => false, 'code' => 'auth', 'error' => 'This account has no access to the theme dashboard.']);
		if ($verb === 'state') $this->json(['ok' => true] + $this->live($request));
		if (!in_array($verb, ['save', 'draft', 'upload', 'pageGet', 'pageSave', 'pageCreate', 'pageMenu', 'pageDelete', 'navSave', 'itemSave', 'itemDelete', 'scopusSave', 'blockCreate', 'blockDelete', 'articles', 'figures'], true)) $this->json(['ok' => false, 'error' => 'Unknown command.']);
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->json(['ok' => false, 'error' => 'POST is required.']);
		// Token OJS kedaluwarsa setelah 1 jam. Token baru ikut dikirim supaya dashboard bisa mengulang sendiri tanpa memuat ulang halaman.
		if (!$request->checkCSRF()) $this->json(['ok' => false, 'code' => 'csrf', 'token' => $request->getSession()->getCSRFToken()]);
		// Isi dikirim base64 supaya HTML di dalamnya tidak ditolak filter keamanan server (mod_security).
		$in = json_decode((string) base64_decode(strtr((string) $request->getUserVar('data'), '-_', '+/'), true), true);
		if (!is_array($in)) $this->json(['ok' => false, 'error' => 'The data arrived incomplete. It may exceed the size limit of the server.']);
		try {
			$out = $this->{'do' . ucfirst($verb)}($request, $in);
		} catch (CheesaDashError $e) {
			$this->json(['ok' => false, 'error' => $e->getMessage()]);
		} catch (\Throwable $e) {
			error_log('CHEESA Theme dashboard (' . $verb . '): ' . $e->getMessage());
			$this->json(['ok' => false, 'error' => 'Something went wrong on the server. The details are in the OJS error log.']);
		}
		$this->json(['ok' => true] + $out);
	}

	private function json($data) {
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
		exit;
	}

	private function page($request) {
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
		header('X-Frame-Options: SAMEORIGIN');
		$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
		$c = $request->getContext();
		$back = $c ? $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'management', 'settings', 'website') : $request->getBaseUrl();
		$stop = '';
		if (!self::canUse($request)) $stop = 'This dashboard is only for Journal Managers and Journal Editors of this journal.';
		elseif ($r = $this->theme->licenseReason()) $stop = 'The theme is not active: its licence file is missing or does not cover this domain or journal.';
		elseif (!$this->theme->isActive()) $stop = 'This journal does not use CHEESA Theme yet. Choose it under Website > Appearance > Theme, then open the dashboard again.';
		$base = $request->getBaseUrl() . '/' . $this->theme->getPluginPath();
		$v = $h($this->theme->version());
		echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
			. '<title>Theme dashboard' . ($c ? ' | ' . $h($c->getLocalizedName()) : '') . '</title>'
			. '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">'
			. '<link rel="stylesheet" href="' . $h($base) . '/styles/cheesa-dashboard.css?v=' . $v . '"></head><body>';
		if ($stop) {
			echo '<main class="cd-stop"><h1>Theme dashboard</h1><p>' . $h($stop) . '</p><a href="' . $h($back) . '">Back to OJS</a></main></body></html>';
			exit;
		}
		$json = json_encode($this->state($request, $back), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
		echo '<div id="cd-app"><noscript>This dashboard needs JavaScript.</noscript></div><script type="application/json" id="cd-state">' . $json . '</script>'
			. '<script src="' . $h($base) . '/js/cheesa-dashboard.js?v=' . $v . '"></script></body></html>';
		exit;
	}

	/* ================================================================
	 * Keadaan awal
	 * ================================================================ */

	/** Bagian yang boleh disegarkan kapan saja: token, halaman statis, menu. */
	private function live($request) {
		return ['token' => $request->getSession()->getCSRFToken(), 'user' => (int) $request->getUser()->getId()] + $this->pagesState($request);
	}

	private function state($request, $back) {
		$c = $request->getContext(); $d = $request->getDispatcher();
		$u = function ($page = null, $op = null, $path = null) use ($d, $request) { return $d->url($request, ROUTE_PAGE, null, $page, $op, $path); };
		$preview = [['Home page', $u('index'), 'home'], ['Latest issue', $u('issue', 'current'), 'issue'], ['Archive', $u('issue', 'archive'), 'archive']];
		if ($a = $this->latestArticle($c->getId())) $preview[] = ['Article page', $u('article', 'view', $a), 'article'];
		$preview[] = ['Editorial team', $u('about', 'editorialTeam'), 'team'];
		$preview[] = ['About the journal', $u('about'), 'about'];
		$preview[] = ['Submissions', $u('about', 'submissions'), 'submissions'];
		$options = [];
		foreach ($this->theme->dashOptions() as $name => $o) {
			$options[$name] = ['label' => $o->label ?? $name, 'description' => $o->description ?? '', 'default' => $o->default ?? '', 'options' => $o->options ?? null];
		}
		$defaults = self::EXTRAS;
		foreach ($options as $n => $o) $defaults[$n] = is_bool($o['default']) ? $o['default'] : (string) $o['default'];
		foreach (CheesaThemeHero::DEFAULTS as $n => $v) $defaults['hero.' . $n] = $v;
		$w = CheesaWidgets::defaults();
		foreach (CheesaWidgets::fields() as $n) $defaults['w.' . $n] = $w[$n];
		if ($c->getData('enableAnnouncements')) $preview[] = ['Announcements', $u('announcement'), 'news'];
		foreach ([['For readers', 'information', 'readers'], ['For authors', 'information', 'authors'], ['For librarians', 'information', 'librarians'], ['Privacy statement', 'about', 'privacy']] as $x) $preview[] = [$x[0], $u($x[1], $x[2]), $x[2]];
		if ($this->theme->extra('chRank') === 'on') $preview[] = ['Article rankings', $u('rankings'), 'rankings'];
		if ($this->theme->widgets()->hasScopusPage($c->getId())) $preview[] = ['Scopus citedness', $u('scopusCitedness'), 'scopus'];
		$asset = function ($f) use ($request) { return $this->theme->assetUrl($request, 'js/' . $f); };
		$name = (string) $c->getLocalizedAcronym();
		return $this->live($request) + [
			'urls' => ['rank' => $u('rankings'), 'api' => self::url($request, $this->theme, 'VERB'), 'back' => $back, 'site' => $u('index'), 'login' => $u('login'),
				'plugins' => $u('management', 'settings', 'website') . '#plugins', 'news' => $u('management', 'settings', 'announcements'), 'panel' => $u('cheesapanel'), 'files' => $request->getBaseUrl() . '/' . $this->filesPath($c) . '/'],
			'langs' => $this->langs($c), 'lang' => $c->getPrimaryLocale(), 'blocks' => $this->blocks($c), 'custom' => CheesaThemeBlocks::names((int) $c->getId()),
			'journal' => ['name' => $c->getLocalizedName(), 'mark' => mb_substr($name !== '' ? $name : $c->getLocalizedName(), 0, 2), 'path' => $c->getPath(), 'id' => (int) $c->getId()],
			'values' => $this->values($c), 'defaults' => $defaults, 'options' => $options,
			'scopus' => $this->theme->widgets()->scopusStatus($c->getId()), 'scopusJs' => [$asset('vendor/pdf.min.js'), $asset('scopus-parse.js'), $asset('vendor/pdf.worker.min.js')],
			'figures' => CheesaFigures::KEYS,
			'fonts' => array_map(function ($f) { return $f[0]; }, self::FONTS),
			'previews' => $preview, 'countries' => $this->countries(), 'plugins' => $this->plugins($c->getId()), 'version' => $this->theme->version(),
		];
	}

	/** Semua nilai yang tersimpan saat ini (draf tidak ikut). */
	private function values($c) {
		$cid = (int) $c->getId(); $out = [];
		$saved = $this->theme->getOptionValues($cid);
		foreach ($this->theme->dashOptions() as $n => $o) {
			$v = isset($saved[$n]) ? $saved[$n] : ($o->default ?? '');
			$out[$n] = is_bool($o->default ?? '') ? (bool) $v : trim((string) $v);
		}
		foreach (self::EXTRAS as $n => $def) { $v = $this->theme->getSetting($cid, $n); $out[$n] = $v !== null ? self::unpack($v) : ($n === 'chBoard' ? $this->theme->oldBoard($cid) : ($n === 'chFigOwn' ? CheesaFigures::oldOwn($c->getData('additionalHomeContent', $c->getPrimaryLocale())) : $def)); }
		foreach (CheesaThemeHero::DEFAULTS as $n => $def) {
			$v = CheesaThemeHero::saved($cid, $n);
			$out['hero.' . $n] = is_bool($def) ? (bool) $v : (is_int($def) ? (int) $v : (string) $v);
		}
		foreach (CheesaWidgets::fields() as $n) $out['w.' . $n] = (string) $this->theme->widgets()->opt($cid, $n);
		return $out + CheesaThemeBlocks::values($c, array_keys($this->langs($c))) + $this->codeValues($cid) + $this->ctxValues($c);
	}

	private function codeValues($cid) {
		$out = [];
		if ($p = $this->headerPlugin($cid)) foreach (self::CODE as $n => $f) $out[$n] = (string) $p->getSetting($cid, $f);
		return $out;
	}

	/* ---------- isian Appearance > Setup / Advanced ---------- */

	private function filesPath($c) {
		import('classes.file.PublicFileManager');
		return (new PublicFileManager())->getContextFilesPath((int) $c->getId());
	}

	/** @return array kode bahasa => nama, bahasa utama lebih dulu */
	private function langs($c) {
		$names = AppLocale::getAllLocales(); $p = $c->getPrimaryLocale(); $out = [$p => $names[$p] ?? $p];
		foreach ((array) $c->getSupportedFormLocales() as $l) $out[$l] = $names[$l] ?? $l;
		return $out;
	}

	private function ctxValues($c) {
		$out = [];
		foreach (self::CTX as $n => $type) {
			if ($type === 'blocks') { $out['ctx.' . $n] = implode(',', array_filter((array) $c->getData($n), 'is_string')); continue; }
			if ($type === 'css') { $v = $c->getData($n); $out['ctx.' . $n] = is_array($v) ? (string) ($v['uploadName'] ?? '') : ''; continue; }
			if ($type === 'plain') { $out['ctx.' . $n] = (string) $c->getData($n); continue; }
			if ($type === 'int') { $out['ctx.' . $n] = (int) $c->getData($n); continue; }
			if ($type === 'bool') { $out['ctx.' . $n] = (bool) $c->getData($n); continue; }
			foreach ($this->langs($c) as $l => $x) {
				$at = $l === $c->getPrimaryLocale() ? '' : '@' . $l; $v = $c->getData($n, $l);
				if ($type === 'html' || $type === 'text') $out['ctx.' . $n . $at] = (string) $v;
				else {
					$out['ctx.' . $n . $at] = is_array($v) ? (string) ($v['uploadName'] ?? '') : '';
					$out['ctx.' . $n . '.alt' . $at] = is_array($v) ? (string) ($v['altText'] ?? '') : '';
				}
			}
		}
		return $out;
	}

	/** @return array|null [nama isian, bagian alt?, bahasa] */
	private function ctxKey($c, $key) {
		if (!preg_match('/^ctx\.(\w+?)(\.alt)?(?:@(.+))?$/', $key, $m) || !isset(self::CTX[$m[1]])) return null;
		$l = $m[3] ?? '';
		if ($l === '') $l = $c->getPrimaryLocale();
		$multi = in_array(self::CTX[$m[1]], self::CTX_LANG, true);
		if (!isset($this->langs($c)[$l]) || (!$multi && isset($m[3])) || (!empty($m[2]) && self::CTX[$m[1]] !== 'image')) return null;
		return [$m[1], !empty($m[2]), $l];
	}

	/** Blok sidebar yang tersedia di jurnal ini. */
	private function blocks($c) {
		$out = [];
		try { foreach ((array) PluginRegistry::loadCategory('blocks', true) as $name => $p) $out[$name] = trim(strip_tags((string) $p->getDisplayName())) ?: $name; } catch (\Throwable $e) {}
		return (object) $out;
	}

	/** Ubah nilai dashboard menjadi data jurnal seperti yang disimpan OJS. */
	public function ctxParams($c, $set) {
		$out = []; $now = Core::getCurrentDate(); $dir = Core::getBaseDir() . '/' . $this->filesPath($c) . '/';
		foreach ($set as $key => $v) {
			if (strpos($key, 'ctx.') !== 0 || !($k = $this->ctxKey($c, $key))) continue;
			list($n, $alt, $l) = $k; $type = self::CTX[$n];
			if ($type === 'blocks') { $out[$n] = $v === '' ? [] : explode(',', $v); continue; }
			if ($type === 'css') { $out[$n] = $v === '' ? null : ['name' => $v, 'uploadName' => $v, 'dateUploaded' => $now]; continue; }
			if (!in_array($type, self::CTX_LANG, true)) { $out[$n] = $v === '' ? null : $v; continue; }
			if (!isset($out[$n])) $out[$n] = (array) $c->getData($n);
			if ($type === 'html') { $out[$n][$l] = $v; continue; }
			if ($type === 'text') { $out[$n][$l] = $v === '' ? null : $v; continue; }
			$old = $out[$n][$l] ?? null;
			if ($alt) { if (is_array($old)) $out[$n][$l]['altText'] = $v; continue; }
			if ($v === '') { $out[$n][$l] = null; continue; }
			$i = @getimagesize($dir . $v);
			$out[$n][$l] = ['name' => $v, 'uploadName' => $v, 'width' => $i ? $i[0] : 0, 'height' => $i ? $i[1] : 0, 'dateUploaded' => $now,
				'altText' => (string) ($set[str_replace('ctx.' . $n, 'ctx.' . $n . '.alt', $key)] ?? (is_array($old) ? ($old['altText'] ?? '') : ''))];
		}
		return $out;
	}

	/** Hapus unggahan dashboard yang tidak jadi dipakai, supaya folder jurnal dan backup tidak membengkak. */
	private function cleanUploads($c) {
		$used = array_flip(array_filter($this->ctxValues($c), 'strlen'));
		foreach ((array) glob(Core::getBaseDir() . '/' . $this->filesPath($c) . '/cheesa-ctx-*') as $f) {
			if (!isset($used[basename($f)]) && filemtime($f) < time() - 86400) @unlink($f);
		}
	}

	private function latestArticle($cid) {
		$dao = DAORegistry::getDAO('PluginSettingsDAO');
		foreach ($dao->retrieveRange('SELECT s.submission_id AS id FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.context_id = ? AND s.status = 3 ORDER BY p.date_published DESC, s.submission_id DESC',
			[(int) $cid], new DBResultRange(1, 1)) as $r) return (int) ((array) $r)['id'];
		return 0;
	}

	private function countries() {
		$out = [];
		try {
			$f = new \Sokil\IsoCodes\IsoCodesFactory();
			foreach ($f->getCountries() as $x) $out[$x->getAlpha2()] = CheesaThemeBoard::SHORT[$x->getAlpha2()] ?? $x->getName();
			asort($out);
		} catch (\Throwable $e) {}
		return (object) $out;
	}

	/** Plugin CHEESA & plugin terkait beserta versinya. */
	private function plugins($cid) {
		$out = []; $root = Core::getBaseDir() . '/plugins/';
		foreach (array_merge((array) glob($root . '*/cheesa*/version.xml'), (array) glob($root . '*/{journalHero,journalWidgets,crossmarkButton,reviewArchive,countryStats,staticPages}/version.xml', GLOB_BRACE)) as $f) {
			$x = (string) @file_get_contents($f); $dir = basename(dirname($f)); $cat = basename(dirname($f, 2));
			if ($dir === 'cheesaNovelty') { $on = true; $label = 'CHEESA Theme'; }
			else {
				$p = null;
				foreach ((array) PluginRegistry::getPlugins($cat) as $q) if (basename($q->getPluginPath()) === $dir) $p = $q;
				$on = (bool) DAORegistry::getDAO('PluginSettingsDAO')->getSetting($cid, strtolower($dir) . 'plugin', 'enabled');
				$label = $p ? $p->getDisplayName() : $dir;
			}
			$out[] = ['merged' => in_array($dir, ['journalHero', 'journalWidgets'], true), 'name' => strip_tags($label), 'version' => preg_match('#<release>\s*([\d.]+)#', $x, $m) ? $m[1] : '?', 'on' => $on];
		}
		usort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
		return $out;
	}

	/* ================================================================
	 * Simpan & pratinjau
	 * ================================================================ */

	/** Artikel terbit untuk Editorial Pick: dicari menurut judul/penulis, atau diambil menurut id. */
	private function doArticles($request, $in) {
		$a = $this->theme->articles($request->getContext()->getId());
		return ['found' => isset($in['ids']) ? $a->find($request, '', array_slice(array_map('intval', (array) $in['ids']), 0, 20)) : $a->find($request, mb_substr((string) ($in['q'] ?? ''), 0, 100))];
	}

	/** Angka statistik OJS untuk semua pilihan periode, selalu dihitung baru. */
	private function doFigures($request, $in) {
		$f = new CheesaFigures($this->theme); $out = [];
		foreach (array_keys(CheesaFigures::PERIODS) as $p) $out[] = ['id' => (string) $p, 'values' => (object) $f->values($request->getContext()->getId(), (string) $p, true)];
		return ['figures' => $out];
	}

	private function doSave($request, $in) {
		$c = $request->getContext(); $cid = (int) $c->getId();
		$set = $this->clean((array) ($in['set'] ?? []));   // semua diperiksa dulu; bila satu salah, tidak ada yang tersimpan
		$opts = $this->theme->dashOptions(); $widgets = false;
		$css = false;
		// kotak buatan sendiri yang diambil dari Additional content ikut disimpan, supaya tetap ada bila isi lama dihapus
		if (($set['chFig'] ?? '') === 'on' && !isset($set['chFigOwn']) && $this->theme->getSetting($cid, 'chFigOwn') === null) $set['chFigOwn'] = CheesaFigures::oldOwn($c->getData('additionalHomeContent', $c->getPrimaryLocale()));
		foreach ($set as $n => $v) {
			if (isset($opts[$n])) {
				if (strpos($n, 'ch') !== 0) $css = true;
				// OJS menghapus nilai kosong sehingga kembali ke bawaan; satu spasi berarti "memang dikosongkan"
				$this->theme->saveOption($n, $v === '' && (string) ($opts[$n]->default ?? '') !== '' ? ' ' : $v, $cid);
			} elseif (isset(self::EXTRAS[$n])) {
				$this->theme->updateSetting($cid, $n, self::pack($v), 'string');
			} elseif (strpos($n, 'hero.') === 0) {
				CheesaThemeHero::save($cid, substr($n, 5), $v);
			} elseif (strpos($n, 'w.') === 0) {
				$this->theme->widgets()->save($cid, substr($n, 2), $v); $widgets = true;
			}
		}
		if ($widgets) $this->theme->widgets()->clearCache($cid);
		CheesaThemeBlocks::save($cid, $this->blockSet($c, $set));
		foreach (self::CODE as $n => $f) if (isset($set[$n])) $this->headerPlugin($cid)->updateSetting($cid, $f, $set[$n], 'string');
		if ($params = $this->ctxParams($c, $set)) {
			$new = Services::get('context')->edit($c, $params, $request);
			$this->cleanUploads($new ?: $c);
		}
		if ($css) {   // gaya Default Theme disusun dari LESS lalu disimpan di cache OJS
			$tm = TemplateManager::getManager($request); $tm->clearTemplateCache(); $tm->clearCssCache();
		}
		@unlink($this->draftFile($request));
		return ['saved' => count($set)];
	}

	/** Perubahan pada blok buatan sendiri, siap disimpan atau dipratinjau. */
	public function blockSet($c, $set) { return CheesaThemeBlocks::merge($c, array_keys($this->langs($c)), $set); }

	private function needBlocks($request) {
		$n = CheesaThemeBlocks::names((int) $request->getContext()->getId());
		if ($n === null) throw new CheesaDashError('Custom blocks need the Custom Block Manager plugin. Turn it on under Website > Plugins, then reload this page.');
		return $n;
	}

	private function doBlockCreate($request, $in) {
		$this->needBlocks($request); $c = $request->getContext();
		$t = trim(strip_tags((string) ($in['title'] ?? '')));
		if ($t === '') throw new CheesaDashError('The block needs a title.');
		$n = CheesaThemeBlocks::create($c, mb_substr($t, 0, 200), (array) $this->blocks($c));
		return ['name' => $n, 'values' => CheesaThemeBlocks::values($c, array_keys($this->langs($c)), $n)];
	}

	/** Blok dihapus beserta isinya, lalu dilepas dari susunan sidebar yang tersimpan. */
	private function doBlockDelete($request, $in) {
		$n = (string) ($in['name'] ?? ''); $c = $request->getContext(); $cid = (int) $c->getId();
		if (!in_array($n, $this->needBlocks($request), true)) throw new CheesaDashError('This block no longer exists. Reload the page.');
		$side = (array) $c->getData('sidebar');
		if (in_array($n, $side, true)) Services::get('context')->edit($c, ['sidebar' => array_values(array_diff($side, [$n]))], $request);
		$cols = (string) $this->theme->getSetting($cid, 'chHomeCols');
		if (strpos($cols, '|') !== false) $this->theme->updateSetting($cid, 'chHomeCols', implode('|', array_map(function ($x) use ($n) { return implode(',', array_diff(explode(',', $x), [$n])); }, explode('|', $cols, 2))), 'string');
		CheesaThemeBlocks::delete($cid, $n);
		return [];
	}

	/** Hasil bacaan PDF Scopus dari browser; langsung tersimpan (berkas PDF tidak dikirim). */
	private function doScopusSave($request, $in) {
		$cid = (int) $request->getContext()->getId(); $w = $this->theme->widgets();
		if (!$w->saveScopusPdf($cid, $in)) throw new CheesaDashError('The Scopus data is incomplete, or too long to store. Nothing was changed.');
		return ['scopus' => $w->scopusStatus($cid)];
	}

	private function doDraft($request, $in) {
		$set = $this->clean((array) ($in['set'] ?? []), true);
		$f = $this->draftFile($request);
		if (@file_put_contents($f, "<?php exit; ?>\n" . json_encode($set), LOCK_EX) === false) throw new CheesaDashError('The OJS cache folder is not writable, so the preview shows only what is saved.');
		return [];
	}

	private function draftFile($request) {
		return Core::getBaseDir() . '/cache/cheesaThemeDraft-' . (int) $request->getContext()->getId() . '-' . (int) $request->getUser()->getId() . '.php';
	}

	/** Draf milik pengguna ini, hanya untuk alamat ber-?chpreview=1. */
	public function readDraft($request) {
		if (empty($_GET['chpreview']) || !self::canUse($request)) return [];
		$f = $this->draftFile($request);
		if (!is_file($f) || filemtime($f) < time() - 86400) return [];
		$d = json_decode(substr((string) @file_get_contents($f), 15), true);
		return is_array($d) ? $d : [];
	}

	/** Periksa & rapikan nilai. Pada draf, nilai yang belum sah dilewati saja. */
	private function clean($set, $draft = false) {
		$opts = $this->theme->dashOptions(); $out = [];
		foreach ($set as $n => $v) {
			$err = null;
			if (strpos($n, 'hero.') === 0) {
				$k = substr($n, 5);
				if (!array_key_exists($k, CheesaThemeHero::DEFAULTS)) continue;
				$def = CheesaThemeHero::DEFAULTS[$k];
				$v = is_bool($def) ? (bool) $v : (is_int($def) ? max(0, (int) $v) : trim((string) $v));
				if (strpos($k, 'color') === 0 && !$this->isColor($v)) $err = 'Hero colours must be a code such as #0F2A4A.';
			} elseif (strpos($n, 'w.') === 0) {
				if (!in_array(substr($n, 2), CheesaWidgets::fields(), true)) continue;
				$v = trim(str_replace("\r\n", "\n", (string) $v));
			} elseif (isset(self::CODE[$n])) {
				if (!$this->headerPlugin((int) Application::get()->getRequest()->getContext()->getId())) continue;
				$v = (string) $v;
			} elseif (strpos($n, 'cb.') === 0) {
				$c = Application::get()->getRequest()->getContext();
				if (!($k = CheesaThemeBlocks::key($c, array_keys($this->langs($c)), $n))) continue;
				$v = $k[0] === 'show' ? (bool) $v : ($k[0] === 'title' ? trim((string) $v) : (string) $v);
			} elseif (strpos($n, 'ctx.') === 0) {
				$c = Application::get()->getRequest()->getContext();
				if (!($k = $this->ctxKey($c, $n))) continue;
				$v = (string) $v; $type = $k[1] ? 'alt' : self::CTX[$k[0]];
				if ($type === 'int') $v = max(0, (int) $v);
				elseif ($type === 'bool') $v = (bool) $v;
				elseif ($type === 'text' || $type === 'plain') $v = trim($v);
				elseif ($type === 'alt') $v = trim(strip_tags($v));
				elseif ($type === 'blocks') {
					$have = (array) $this->blocks($c); $was = (array) $c->getData('sidebar');
					$v = implode(',', array_unique(array_filter(array_map('trim', explode(',', $v)), function ($b) use ($have, $was) { return isset($have[$b]) || ($b !== '' && in_array($b, $was, true)); })));
				} elseif ($type !== 'html' && $v !== '' && $v !== $this->ctxValues($c)[$n]) {
					$ok = preg_match($type === 'css' ? '/^[\w.-]+\.css$/i' : '/^[\w.-]+\.(jpe?g|png|gif|webp|ico)$/i', $v);
					if (!$ok || !is_file(Core::getBaseDir() . '/' . $this->filesPath($c) . '/' . $v)) $err = 'The uploaded file "' . $v . '" is no longer on the server. Upload it again.';
				}
			} elseif (isset($opts[$n]) && is_bool($opts[$n]->default ?? '')) {
				$v = (bool) $v;
			} elseif (isset($opts[$n])) {
				$v = trim(str_replace("\r\n", "\n", (string) $v));
				$o = $opts[$n];
				if (!empty($o->options)) {
					$ok = array_map(function ($x) { return (string) ((array) $x)['value']; }, $o->options);
					if (!in_array($v, $ok, true)) $err = 'Unknown choice for "' . $o->label . '".';
				} elseif ($o->type === 'colour' || preg_match('/^#/', (string) $o->default)) {
					if (!$this->isColor($v)) $err = '"' . $o->label . '" must be a colour code such as #030271.';
				}
			} elseif (isset(self::EXTRAS[$n])) {
				$v = trim(str_replace("\r\n", "\n", (string) $v));
				if ($n === 'chBoard' || $n === 'chReviewers') $v = json_encode($this->cleanBoard(json_decode($v, true)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
				elseif ($n === 'chFont' && !isset(self::FONTS[$v])) $err = 'Unknown font.';
				elseif (in_array($n, ['chFooterBg', 'chFooterLine'], true) && $v !== '' && !$this->isColor($v)) $err = 'Footer colours must be a code such as #030271.';
				elseif ($n === 'chCustomCss' && stripos($v, '</style') !== false) $err = 'Extra CSS cannot contain </style>.';
				elseif ($n === 'chBoardPage' || $n === 'chReviewersPage') { $v = trim($v, ' /'); if ($v !== '' && !preg_match('#^[a-zA-Z0-9/._-]+$#', $v)) $err = 'Unknown page.'; }
				elseif ($n === 'chHomeCols') { if ($v !== '' && !preg_match('/^[^|<>"]*\|[^|<>"]*$/', $v)) $err = 'Unknown column layout.'; }
				elseif ($n === 'chBoardHomeCount') $v = (string) max(0, min(50, (int) $v));
				elseif (isset(self::CHOICES[$n])) { if (!in_array($v, self::CHOICES[$n], true)) $err = 'Unknown choice.'; }
				elseif ($n === 'chRankTabs') $v = implode(',', array_intersect(self::CHOICES['chRankBy'], explode(',', $v))) ?: 'views';
				elseif ($n === 'chFigShow') $v = implode(',', array_intersect(array_keys(CheesaFigures::KEYS), explode(',', $v)));
				elseif ($n === 'chPicks') $v = implode(',', array_slice(array_unique(array_filter(array_map('intval', explode(',', $v)))), 0, 20));
				elseif ($n === 'chPickCount') $v = (string) max(1, min(20, (int) $v));
				elseif (in_array($n, ['chBoardTeam', 'chBoardHome', 'chHero', 'chQuick', 'chRank', 'chRankFilters', 'chPick', 'chFig'], true)) $v = $v === 'on' ? 'on' : 'off';
			} else continue;
			if (!$err && is_string($v) && strlen(isset(self::EXTRAS[$n]) ? self::pack($v) : $v) > (strpos($n, 'ctx.') === 0 ? 400000 : self::MAX_SETTING)) $err = 'The text is too long.';
			if ($err) { if ($draft) continue; throw new CheesaDashError($err); }
			$out[$n] = $v;
		}
		if (!$draft) {
			$c = Application::get()->getRequest()->getContext();
			if ($err = CheesaThemeBlocks::problem($c, $this->blockSet($c, $out), self::MAX_SETTING)) throw new CheesaDashError($err);
			$this->checkCtx($c, $out);
		}
		return $out;
	}

	/** Aturan OJS sendiri untuk data jurnal: ISSN, tautan, isian wajib. */
	private function checkCtx($c, $set) {
		$langs = array_keys($this->langs($c)); $props = [];
		foreach ($this->ctxParams($c, $set) as $n => $v) {
			if (in_array(self::CTX[$n], ['image', 'css', 'blocks'], true)) continue;
			$props[$n] = is_array($v) ? array_map('strval', array_intersect_key($v, array_flip($langs))) : $v;
		}
		if (!$props) return;
		$labels = ['name' => 'Journal title', 'acronym' => 'Initials', 'onlineIssn' => 'Online ISSN', 'printIssn' => 'Print ISSN', 'publisherUrl' => 'Publisher link', 'itemsPerPage' => 'Items per page', 'numPageLinks' => 'Page links'];
		foreach ((array) Services::get('context')->validate(VALIDATE_ACTION_EDIT, $props, $langs, $c->getPrimaryLocale()) as $n => $e) {
			while (is_array($e)) $e = reset($e);
			throw new CheesaDashError(($labels[$n] ?? $n) . ': ' . $e);
		}
	}

	private function isColor($v) { return is_string($v) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v); }

	public static function cleanUrl($v) {
		$v = trim((string) $v);
		if ($v === '') return '';
		// tautan berbagi Google Drive tidak bisa dipakai langsung sebagai gambar
		if (preg_match('#^https://drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:[^\s]*&)?id=)([\w-]{10,})#', $v, $m)) return 'https://drive.google.com/thumbnail?id=' . $m[1] . '&sz=w600';
		return preg_match('#^https?://[^\s"<>]+$#i', $v) ? $v : '';
	}

	private function cleanBoard($rows) {
		$out = [];
		foreach (array_slice(is_array($rows) ? $rows : [], 0, 400) as $r) {
			if (!is_array($r)) continue;
			$t = function ($k, $max = 250) use ($r) { return mb_substr(trim(strip_tags((string) ($r[$k] ?? ''))), 0, $max); };
			$p = ['name' => $t('name'), 'role' => $t('role'), 'aff' => $t('aff', 400), 'cc' => preg_match('/^[A-Z]{2}$/', $t('cc')) ? $t('cc') : '', 'photo' => self::cleanUrl($r['photo'] ?? '')];
			$orcid = $t('orcid');
			$p['orcid'] = preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', $orcid, $m) ? 'https://orcid.org/' . strtoupper($m[1]) : '';
			foreach (['scholar', 'scopus', 'sinta'] as $k) $p[$k] = preg_match('#^https?://[^\s"<>]+$#i', $t($k, 600)) ? $t($k, 600) : '';
			$p['other'] = implode("\n", array_filter(array_map('trim', explode("\n", (string) ($r['other'] ?? ''))), function ($u) { return preg_match('#^https?://[^\s"<>]+$#i', $u); }));
			if (implode('', $p) !== '') $out[] = array_filter($p, 'strlen');
		}
		return $out;
	}

	private function doUpload($request, $in) {
		$for = (string) ($in['for'] ?? '');
		if (isset(self::CTX[$for])) return $this->uploadCtx($request, $for, $in);
		$bin = base64_decode(preg_replace('#^data:[^,]*,#', '', (string) ($in['image'] ?? '')), true);
		if (!$bin) throw new CheesaDashError('The image cannot be read.');
		if (strlen($bin) > self::MAX_IMAGE) throw new CheesaDashError('The image is too large.');
		$i = @getimagesizefromstring($bin);
		$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
		if (!$i || !isset($ext[$i['mime']])) throw new CheesaDashError('The image must be JPG, PNG or WebP.');
		import('classes.file.PublicFileManager');
		$pfm = new PublicFileManager(); $cid = (int) $request->getContext()->getId();
		$name = 'cheesa-dash-' . substr(sha1($bin), 0, 16) . '.' . $ext[$i['mime']];
		if (!$pfm->writeContextFile($cid, $name, $bin)) throw new CheesaDashError('The image could not be saved in the public folder of the journal.');
		return ['url' => $request->getBaseUrl() . '/' . $pfm->getContextFilesPath($cid) . '/' . $name];
	}

	/** Logo, gambar jurnal, favicon, dan stylesheet. Berkas baru dipakai setelah Save. */
	private function uploadCtx($request, $for, $in) {
		$c = $request->getContext();
		$bin = base64_decode(preg_replace('#^data:[^,]*,#', '', (string) ($in['file'] ?? '')), true);
		if (!$bin) throw new CheesaDashError('The file cannot be read.');
		if (strlen($bin) > self::MAX_IMAGE) throw new CheesaDashError('The file is too large.');
		if (self::CTX[$for] === 'css') {
			if (strpos($bin, "\0") !== false || stripos($bin, '<?php') !== false || stripos($bin, '<script') !== false) throw new CheesaDashError('This is not a CSS file.');
			$ext = 'css';
		} elseif (self::CTX[$for] === 'image') {
			$i = @getimagesizefromstring($bin);
			$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico'][$i['mime'] ?? ''] ?? null;
			if (!$ext || ($ext === 'ico' && $for !== 'favicon')) throw new CheesaDashError('The image must be JPG, PNG, GIF or WebP.');
		} else throw new CheesaDashError('Unknown command.');
		import('classes.file.PublicFileManager');
		$name = 'cheesa-ctx-' . $for . '-' . substr(sha1($bin), 0, 12) . '.' . $ext;
		if (!(new PublicFileManager())->writeContextFile((int) $c->getId(), $name, $bin)) throw new CheesaDashError('The file could not be saved in the public folder of the journal.');
		return ['name' => $name];
	}

	/* ================================================================
	 * Halaman. Dua sumber yang dipakai OJS digabung dalam satu daftar:
	 *   id "n12" = halaman dari Website > Setup > Navigation (Custom Page), id "12" = plugin Static Pages.
	 * Halaman baru selalu dibuat sebagai halaman Navigation.
	 * ================================================================ */

	private function pagesDao() { return PluginRegistry::getPlugin('generic', 'staticpagesplugin') ? DAORegistry::getDAO('StaticPagesDAO') : null; }
	private function itemsDao() { return DAORegistry::getDAO('NavigationMenuItemDAO'); }
	private function isNav($p) { return is_a($p, 'NavigationMenuItem'); }

	private function pageUrl($request, $path) {
		$p = explode('/', $path); $page = array_shift($p); $op = array_shift($p);
		return $request->getDispatcher()->url($request, ROUTE_PAGE, null, $page, $op, $p ?: null);
	}

	/** Semua halaman buatan jurnal ini. */
	private function allPages($c) {
		$out = [];
		$it = $this->itemsDao()->getByContextId($c->getId());
		while ($i = $it->next()) if ($i->getType() === NMI_TYPE_CUSTOM && (string) $i->getPath() !== '') $out[] = $i;
		try { if ($dao = $this->pagesDao()) { $it = $dao->getByContextId($c->getId()); while ($p = $it->next()) $out[] = $p; } } catch (\Throwable $e) {}
		return $out;
	}

	private function pagesState($request) {
		$c = $request->getContext();
		list($menu, $parents, $links) = $this->menu($request);
		$pages = []; $paths = [];
		foreach ($this->allPages($c) as $p) {
			$url = $this->pageUrl($request, $p->getPath()); $low = strtolower($p->getPath()); $nav = $this->isNav($p);
			if (isset($paths[$low])) continue;   // OJS menampilkan halaman Navigation bila alamatnya sama
			$paths[$low] = true;
			$pages[] = ['id' => ($nav ? 'n' : '') . $p->getId(), 'path' => $p->getPath(), 'title' => $nav ? $this->itemLabel($p) : (string) $p->getLocalizedTitle(), 'url' => $url,
				'menu' => $nav ? isset($links['item:' . $p->getId()]) : isset($links[$url])];
		}
		usort($pages, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
		$tpl = [];
		foreach (CheesaThemePageTemplates::all() as $k => $t) {
			$has = false;
			foreach (array_merge([$k], $t['also']) as $x) if (isset($paths[strtolower($x)])) $has = true;
			$tpl[] = ['key' => $k, 'title' => $t['title'], 'exists' => $has];
		}
		return ['pages' => $pages, 'parents' => $menu ? $parents : [], 'hasMenu' => (bool) $menu, 'templates' => $tpl, 'locales' => $this->langs($c), 'primary' => $c->getPrimaryLocale(), 'nav' => $this->navState($c)];
	}

	/** Judul item menu seperti yang terlihat di situs. */
	private function itemLabel($i) {
		AppLocale::requireComponents(LOCALE_COMPONENT_PKP_COMMON, LOCALE_COMPONENT_APP_COMMON, LOCALE_COMPONENT_PKP_MANAGER, LOCALE_COMPONENT_APP_MANAGER, LOCALE_COMPONENT_PKP_USER);
		$t = (string) $i->getLocalizedTitle(); $k = (string) $i->getTitleLocaleKey();
		if ($t === '') $t = $k === '' ? '' : ($k[0] === '{' ? $k : __($k));
		return trim(strip_tags(str_replace('{$loggedInUsername}', 'Username', $t)));
	}

	/** @return array [menu utama, [[id item, judul]...] tingkat atas, [alamat => item, "item:id" => item]] */
	private function menu($request) {
		$c = $request->getContext();
		$res = DAORegistry::getDAO('NavigationMenuDAO')->getByArea($c->getId(), 'primary');
		$menu = is_object($res) && method_exists($res, 'next') ? $res->next() : $res;
		if (!$menu) return [null, [], []];
		$top = []; $links = [];
		$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO')->getByMenuId($menu->getId());
		while ($a = $as->next()) {
			$i = $this->itemsDao()->getById($a->getMenuItemId());
			if (!$i) continue;
			if (!$a->getParentId()) $top[] = ['id' => (int) $i->getId(), 'title' => $this->itemLabel($i), 'seq' => (int) $a->getSequence()];
			$links['item:' . $i->getId()] = $i;
			if ($i->getType() === NMI_TYPE_REMOTE_URL) $links[(string) $i->getLocalizedRemoteUrl()] = $i;
		}
		usort($top, function ($a, $b) { return $a['seq'] - $b['seq']; });
		return [$menu, $top, $links];
	}

	private function findPage($request, $id) {
		$c = $request->getContext(); $id = (string) $id;
		if ($id === '' || $id === '0') return [$this->itemsDao(), null];
		if ($id[0] === 'n') {
			$p = $this->itemsDao()->getById((int) substr($id, 1));
			if ($p && ((int) $p->getContextId() !== (int) $c->getId() || $p->getType() !== NMI_TYPE_CUSTOM)) $p = null;
			$dao = $this->itemsDao();
		} else { $dao = $this->pagesDao(); $p = $dao ? $dao->getById((int) $id, (int) $c->getId()) : null; }
		if (!$p) throw new CheesaDashError('This page no longer exists.');
		return [$dao, $p];
	}

	private function needPage($request, $in) {
		$r = $this->findPage($request, $in['id'] ?? '');
		if (!$r[1]) throw new CheesaDashError('This page no longer exists.');
		return $r;
	}

	private function pageByPath($c, $path) {
		foreach ($this->allPages($c) as $p) if (strcasecmp($p->getPath(), $path) === 0) return $p;
		return null;
	}

	private function doPageGet($request, $in) {
		$c = $request->getContext();
		if (($in['id'] ?? '') === 'team') return ['page' => ['id' => 'team', 'path' => '', 'title' => (object) [], 'content' => (object) (array) $c->getData('editorialTeam')]];
		list(, $p) = $this->needPage($request, $in);
		return ['page' => ['id' => ($this->isNav($p) ? 'n' : '') . $p->getId(), 'path' => $p->getPath(), 'title' => (object) (array) $p->getTitle(null), 'content' => (object) (array) $p->getContent(null)]];
	}

	private function doPageSave($request, $in) {
		$c = $request->getContext(); $cid = (int) $c->getId();
		list($dao, $p) = $this->findPage($request, $in['id'] ?? '');
		$path = trim((string) ($in['path'] ?? ''), " /");
		if (!preg_match('#^[a-zA-Z0-9/._-]+$#', $path)) throw new CheesaDashError('The page address can contain only letters, numbers, dots, slashes, underscores and hyphens.');
		$old = $p ? $p->getPath() : null;
		if ($old !== $path) {
			$same = $this->pageByPath($c, $path);
			if ($same && (!$p || get_class($same) !== get_class($p) || (int) $same->getId() !== (int) $p->getId())) throw new CheesaDashError('The address /' . $path . ' is already used by another page.');
			if (in_array(strtolower(explode('/', $path)[0]), self::RESERVED, true)) throw new CheesaDashError('The address /' . $path . ' is used by OJS. Choose another address.');
		}
		$title = $p ? (array) $p->getTitle(null) : []; $content = $p ? (array) $p->getContent(null) : [];
		foreach (array_keys($this->langs($c)) as $l) {
			if (isset($in['title'][$l])) $title[$l] = trim(strip_tags((string) $in['title'][$l]));
			if (isset($in['content'][$l])) $content[$l] = (string) $in['content'][$l];
		}
		if (trim((string) ($title[$c->getPrimaryLocale()] ?? '')) === '') throw new CheesaDashError('The page needs a title.');
		if (!$p) { $p = $dao->newDataObject(); $p->setContextId($cid); $p->setType(NMI_TYPE_CUSTOM); }
		$p->setPath($path); $p->setTitle($title, null); $p->setContent($content, null);
		if ($p->getId()) $dao->updateObject($p); else $dao->insertObject($p);
		if ($old !== null && $old !== $path) foreach (['chBoardPage', 'chReviewersPage'] as $k) {   // kartu tetap mengikuti halamannya
			if ((string) $this->theme->getSetting($cid, $k) === $old) $this->theme->updateSetting($cid, $k, $path, 'string');
		}
		if ($old !== null && !$this->isNav($p)) {   // tautan menu ke halaman Static Pages mengikuti alamat & judul baru
			list(, , $links) = $this->menu($request);
			$u = $this->pageUrl($request, $old);
			if (isset($links[$u])) {
				$i = $links[$u]; $new = $this->pageUrl($request, $path);
				foreach ($title as $l => $t) { if ($t !== '') { $i->setTitle($t, $l); $i->setRemoteUrl($new, $l); } }
				$this->itemsDao()->updateObject($i);
			}
		}
		if ($old === null && isset($in['menu'])) $this->addToMenu($request, $p, $in['menu']);
		return ['id' => ($this->isNav($p) ? 'n' : '') . $p->getId(), 'boardPages' => ['chBoardPage' => (string) $this->theme->getSetting($cid, 'chBoardPage'), 'chReviewersPage' => (string) $this->theme->getSetting($cid, 'chReviewersPage')]] + $this->pagesState($request);
	}

	private function doPageCreate($request, $in) {
		$all = CheesaThemePageTemplates::all(); $c = $request->getContext(); $made = 0; $have = [];
		foreach ($this->pagesState($request)['templates'] as $t) if ($t['exists']) $have[$t['key']] = true;
		foreach ((array) ($in['keys'] ?? []) as $k) {
			if (!isset($all[$k]) || isset($have[$k])) continue;
			$p = $this->itemsDao()->newDataObject(); $p->setContextId((int) $c->getId()); $p->setType(NMI_TYPE_CUSTOM); $p->setPath($k);
			$p->setTitle([$c->getPrimaryLocale() => $all[$k]['title']], null);
			$p->setContent([$c->getPrimaryLocale() => CheesaThemePageTemplates::fill($all[$k]['html'], $c)], null);
			$this->itemsDao()->insertObject($p); $made++;
			$this->addToMenu($request, $p, $in['menu'] ?? 'none');
		}
		return ['made' => $made] + $this->pagesState($request);
	}

	private function doPageMenu($request, $in) {
		list(, $p) = $this->needPage($request, $in);
		if (!empty($in['remove'])) {
			if (!$this->dropFromMenu($request, $p)) throw new CheesaDashError('This page is no longer in the menu. Reload this page.');
		} else $this->addToMenu($request, $p, $in['menu'] ?? 'none');
		return $this->pagesState($request);
	}

	private function doPageDelete($request, $in) {
		list($dao, $p) = $this->needPage($request, $in);
		if ($this->isNav($p)) { $this->deleteItem($p); return $this->pagesState($request); }
		$this->dropFromMenu($request, $p);
		$dao->deleteObject($p);
		return $this->pagesState($request);
	}

	/** $where: 'none', 'top', atau id item induk di menu utama. */
	private function addToMenu($request, $p, $where) {
		if ($where === 'none' || $where === '' || $where === null) return;
		list($menu, $top, $links) = $this->menu($request);
		$url = $this->pageUrl($request, $p->getPath());
		if (!$menu) throw new CheesaDashError('The journal has no main menu under Website > Setup > Navigation.');
		if (isset($links[$url]) || ($this->isNav($p) && isset($links['item:' . $p->getId()]))) return;
		$parent = 0;
		if ($where !== 'top') { foreach ($top as $t) if ($t['id'] === (int) $where) $parent = $t['id']; if (!$parent) throw new CheesaDashError('The parent menu was not found. Reload this page.'); }
		$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
		if ($this->isNav($p)) $i = $p;
		else {
			$i = $this->itemsDao()->newDataObject(); $i->setContextId((int) $request->getContext()->getId()); $i->setType(NMI_TYPE_REMOTE_URL); $i->setPath('');
			foreach ((array) $p->getTitle(null) as $l => $t) if ((string) $t !== '') { $i->setTitle($t, $l); $i->setRemoteUrl($url, $l); }
			$this->itemsDao()->insertObject($i);
		}
		$seq = 0; $sib = $as->getByMenuIdAndParentId($menu->getId(), $parent);
		while ($s = $sib->next()) $seq = max($seq, (int) $s->getSequence() + 1);
		$this->assign($menu->getId(), $i->getId(), $parent, $seq);
		DAORegistry::getDAO('NavigationMenuDAO')->unCache($menu->getId());
	}

	private function assign($menuId, $itemId, $parent, $seq) {
		$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
		$a = $as->newDataObject(); $a->setMenuId((int) $menuId); $a->setMenuItemId((int) $itemId); $a->setParentId((int) $parent); $a->setSequence((int) $seq);
		$as->insertObject($a);
	}

	private function dropFromMenu($request, $p) {
		list($menu, , $links) = $this->menu($request);
		if ($this->isNav($p)) {
			if (!isset($links['item:' . $p->getId()])) return false;
			$this->freeChildren($p->getId(), $menu->getId());
			$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
			foreach ($as->getByMenuItemId($p->getId())->toArray() as $a) if ((int) $a->getMenuId() === (int) $menu->getId()) $as->deleteObject($a);
			DAORegistry::getDAO('NavigationMenuDAO')->unCache($menu->getId());
			return true;
		}
		$url = $this->pageUrl($request, $p->getPath());
		if (!isset($links[$url])) return false;
		$this->deleteItem($links[$url]);
		return true;
	}

	/** Submenu dari item yang dihapus naik ke tingkat atas, bukan ikut hilang. */
	private function freeChildren($itemId, $menuId = null) {
		$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
		$as->update('UPDATE navigation_menu_item_assignments SET parent_id = 0 WHERE parent_id = ?' . ($menuId ? ' AND navigation_menu_id = ?' : ''), $menuId ? [(int) $itemId, (int) $menuId] : [(int) $itemId]);
	}

	private function deleteItem($i) {
		$menus = [];
		foreach (DAORegistry::getDAO('NavigationMenuItemAssignmentDAO')->getByMenuItemId($i->getId())->toArray() as $a) $menus[] = $a->getMenuId();
		$this->freeChildren($i->getId());
		$this->itemsDao()->deleteById($i->getId());
		foreach ($menus as $m) DAORegistry::getDAO('NavigationMenuDAO')->unCache($m);
	}

	/* ================================================================
	 * Navigation: susunan menu dan itemnya
	 * ================================================================ */

	private function navState($c) {
		$types = []; try { $types = Services::get('navigationMenu')->getMenuItemTypes(); } catch (\Throwable $e) {}
		$items = []; $menus = [];
		$it = $this->itemsDao()->getByContextId($c->getId());
		while ($i = $it->next()) {
			$t = $i->getType(); $kind = $t === NMI_TYPE_CUSTOM ? 'page' : ($t === NMI_TYPE_REMOTE_URL ? 'link' : 'ojs');
			$items[(int) $i->getId()] = ['label' => $this->itemLabel($i) ?: '(no title)', 'title' => (object) (array) $i->getTitle(null), 'kind' => $kind,
				'type' => $kind === 'ojs' ? strip_tags((string) ($types[$t]['title'] ?? $t)) : '', 'path' => (string) $i->getPath(), 'url' => (object) (array) $i->getRemoteUrl(null)];
		}
		$ms = DAORegistry::getDAO('NavigationMenuDAO')->getByContextId($c->getId()); $as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
		while ($m = $ms->next()) {
			$top = []; $kids = [];
			foreach ($as->getByMenuId($m->getId())->toArray() as $a) {   // sudah urut menurut seq
				$id = (int) $a->getMenuItemId(); if (!isset($items[$id])) continue;
				if ($a->getParentId()) $kids[(int) $a->getParentId()][] = $id; else $top[] = $id;
			}
			$tree = [];
			foreach ($top as $id) { $tree[] = ['id' => $id, 'kids' => $kids[$id] ?? []]; unset($kids[$id]); }
			foreach ($kids as $x) foreach ($x as $id) $tree[] = ['id' => $id, 'kids' => []];   // induknya sudah tidak ada
			$menus[] = ['id' => (int) $m->getId(), 'title' => $m->getTitle(), 'area' => (string) $m->getAreaName(), 'tree' => $tree];
		}
		usort($menus, function ($a, $b) { return ($b['area'] === 'primary') - ($a['area'] === 'primary'); });
		return ['items' => (object) $items, 'menus' => $menus];
	}

	private function ownItem($c, $id) {
		$i = $this->itemsDao()->getById((int) $id);
		if (!$i || (int) $i->getContextId() !== (int) $c->getId()) throw new CheesaDashError('This menu item no longer exists. Reload this page.');
		return $i;
	}

	private function doNavSave($request, $in) {
		$c = $request->getContext(); $dao = DAORegistry::getDAO('NavigationMenuDAO');
		$m = $dao->getById((int) ($in['menu'] ?? 0), (int) $c->getId());
		if (!$m || (int) $m->getContextId() !== (int) $c->getId()) throw new CheesaDashError('This menu no longer exists. Reload this page.');
		if (!is_array($in['tree'] ?? null)) throw new CheesaDashError('The menu arrived incomplete. Nothing is changed.');
		$rows = []; $seen = [];
		$put = function ($id, $parent, $seq) use (&$rows, &$seen, $c) {
			$id = (int) $id; if (isset($seen[$id])) throw new CheesaDashError('The same item is in the menu twice.');
			$this->ownItem($c, $id); $seen[$id] = true; $rows[] = [$id, $parent, $seq];
		};
		foreach (array_values($in['tree']) as $s => $t) {
			$put($t['id'] ?? 0, 0, $s);
			foreach (array_values((array) ($t['kids'] ?? [])) as $k => $id) $put($id, (int) $t['id'], $k);
		}
		DAORegistry::getDAO('NavigationMenuItemAssignmentDAO')->deleteByMenuId($m->getId());   // cara yang sama dengan formulir OJS
		foreach ($rows as $r) $this->assign($m->getId(), $r[0], $r[1], $r[2]);
		$dao->unCache($m->getId());
		return $this->pagesState($request);
	}

	/** Judul (semua jenis) dan alamat (hanya tautan). Tanpa id = tautan baru. */
	private function doItemSave($request, $in) {
		$c = $request->getContext(); $p = $c->getPrimaryLocale(); $new = empty($in['id']);
		if ($new) { $i = $this->itemsDao()->newDataObject(); $i->setContextId((int) $c->getId()); $i->setType(NMI_TYPE_REMOTE_URL); $i->setPath(''); }
		else $i = $this->ownItem($c, $in['id']);
		$link = $i->getType() === NMI_TYPE_REMOTE_URL; $title = (array) $i->getTitle(null); $url = (array) $i->getRemoteUrl(null); $drop = [];
		foreach (array_keys($this->langs($c)) as $l) {
			if (isset($in['title'][$l])) { $title[$l] = trim(strip_tags((string) $in['title'][$l])); if ($title[$l] === '') { unset($title[$l]); $drop[] = ['title', $l]; } }
			if ($link && isset($in['url'][$l])) {
				$url[$l] = trim((string) $in['url'][$l]);
				if ($url[$l] === '') { unset($url[$l]); $drop[] = ['remoteUrl', $l]; }
				elseif (!preg_match('#^https?://[^\s"<>]+$#i', $url[$l])) throw new CheesaDashError('The address must start with https:// and contain no spaces.');
			}
		}
		if (($link || $i->getType() === NMI_TYPE_CUSTOM) && empty($title[$p])) throw new CheesaDashError('The menu item needs a title.');
		if ($link && empty($url[$p])) throw new CheesaDashError('The menu item needs an address.');
		foreach ($title as $l => $t) $i->setTitle($t, $l);
		foreach ($drop as $d) $i->setData($d[0], null, $d[1]);
		if ($link) foreach ($url as $l => $u) $i->setRemoteUrl($u, $l);
		if ($new) $this->itemsDao()->insertObject($i); else $this->itemsDao()->updateObject($i);
		foreach ($drop as $d) $this->itemsDao()->update('DELETE FROM navigation_menu_item_settings WHERE navigation_menu_item_id = ? AND setting_name = ? AND locale = ?', [(int) $i->getId(), $d[0], $d[1]]);
		return ['item' => (int) $i->getId()] + $this->pagesState($request);
	}

	private function doItemDelete($request, $in) {
		$i = $this->ownItem($request->getContext(), $in['id'] ?? 0);
		if ($i->getType() !== NMI_TYPE_REMOTE_URL) throw new CheesaDashError('Only links can be deleted here.');
		$this->deleteItem($i);
		return $this->pagesState($request);
	}
}

class CheesaDashError extends Exception {}
