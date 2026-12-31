<?php

/**
 * CheesaThemeDashboard — dashboard satu halaman untuk CHEESA Theme (OJS 3.3).
 *
 * Dibuka lewat aksi "manage" pada daftar plugin OJS, jadi hak aksesnya mengikuti OJS:
 * hanya Journal Manager / Journal Editor (peran yang sama) dan Site Admin yang juga manajer jurnal ini.
 *
 * Nama nilai:
 *   chXxx        opsi tema (sama dengan Appearance > Theme) atau data tambahan dashboard (EXTRAS)
 *   hero.xxx     pengaturan plugin Journal Hero (bila aktif)
 *   ctx.NAMA     isian Appearance > Setup / Advanced milik jurnal (lihat CTX), bahasa utama;
 *                ctx.NAMA@id_ID = bahasa lain, ctx.NAMA.alt = teks alternatif gambar
 */
class CheesaThemeDashboard {

	/** Data yang hanya diatur dari dashboard (tidak muncul di Appearance > Theme). */
	const EXTRAS = [
		'chFont' => 'inter',
		'chFooterBg' => '',
		'chFooterLine' => '',
		'chBoard' => '[]',
		'chBoardTeam' => 'off',
		'chBoardHome' => 'off',
		'chBoardHomeCount' => '4',
		'chBoardTitle' => 'Editorial Board',
		'chCustomCss' => '',
	];

	/** Isian Appearance > Setup dan Advanced. Disimpan di tempat yang sama dengan OJS. */
	const CTX = [
		'pageHeaderLogoImage' => 'image',
		'journalThumbnail' => 'image',
		'homepageImage' => 'image',
		'favicon' => 'image',
		'pageFooter' => 'html',
		'additionalHomeContent' => 'html',
		'sidebar' => 'blocks',
		'styleSheet' => 'css',
	];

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
		'notification', 'oai', 'orcidapi', 'pages', 'payment', 'payments', 'preprints', 'reviewer', 'rt', 'search', 'sitemap', 'stats', 'submission', 'submissions',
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

	/** Manajer / editor jurnal (peran 16) di jurnal yang sedang dibuka. */
	public static function canUse($request) {
		$u = $request->getUser(); $c = $request->getContext();
		return $u && $c && $u->hasRole([16], (int) $c->getId());
	}

	/** Dipanggil dari ThemePlugin::manage(). Selalu mengakhiri permintaan. */
	public function handle($request) {
		$verb = (string) $request->getUserVar('verb');
		if ($verb === 'dashboard') $this->page($request);
		if (!self::canUse($request)) $this->json(['ok' => false, 'code' => 'auth', 'error' => 'This account has no access to the theme dashboard.']);
		if ($verb === 'state') $this->json(['ok' => true] + $this->live($request));
		if (!in_array($verb, ['save', 'draft', 'upload', 'pageGet', 'pageSave', 'pageCreate', 'pageMenu', 'pageDelete'], true)) $this->json(['ok' => false, 'error' => 'Unknown command.']);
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
		$hero = $this->hero();
		if ($hero) foreach (JournalHeroPlugin::DEFAULTS as $n => $v) $defaults['hero.' . $n] = $v;
		$name = (string) $c->getLocalizedAcronym();
		return $this->live($request) + [
			'urls' => ['api' => self::url($request, $this->theme, 'VERB'), 'back' => $back, 'site' => $u('index'), 'login' => $u('login'),
				'plugins' => $u('management', 'settings', 'website') . '#plugins', 'panel' => $u('cheesapanel'), 'files' => $request->getBaseUrl() . '/' . $this->filesPath($c) . '/'],
			'langs' => $this->langs($c), 'lang' => $c->getPrimaryLocale(), 'blocks' => $this->blocks($c),
			'journal' => ['name' => $c->getLocalizedName(), 'mark' => mb_substr($name !== '' ? $name : $c->getLocalizedName(), 0, 2), 'path' => $c->getPath(), 'id' => (int) $c->getId()],
			'values' => $this->values($c), 'defaults' => $defaults, 'options' => $options, 'hero' => (bool) $hero,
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
		foreach (self::EXTRAS as $n => $def) { $v = $this->theme->getSetting($cid, $n); $out[$n] = $v === null ? $def : (string) $v; }
		if ($hero = $this->hero()) foreach (JournalHeroPlugin::DEFAULTS as $n => $def) {
			$v = $hero->getHeroSetting($cid, $n);
			$out['hero.' . $n] = is_bool($def) ? (bool) $v : (is_int($def) ? (int) $v : (string) $v);
		}
		return $out + $this->ctxValues($c);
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
			foreach ($this->langs($c) as $l => $x) {
				$at = $l === $c->getPrimaryLocale() ? '' : '@' . $l; $v = $c->getData($n, $l);
				if ($type === 'html') $out['ctx.' . $n . $at] = (string) $v;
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
		$multi = in_array(self::CTX[$m[1]], ['image', 'html'], true);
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
			if (!isset($out[$n])) $out[$n] = (array) $c->getData($n);
			if ($type === 'html') { $out[$n][$l] = $v; continue; }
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

	private function hero() {
		$p = PluginRegistry::getPlugin('generic', 'journalheroplugin');
		return $p && $p->getEnabled() && class_exists('JournalHeroPlugin') && method_exists($p, 'getHeroSetting') ? $p : null;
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
			foreach ($f->getCountries() as $x) $out[$x->getAlpha2()] = $x->getName();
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
			$out[] = ['name' => strip_tags($label), 'version' => preg_match('#<release>\s*([\d.]+)#', $x, $m) ? $m[1] : '?', 'on' => $on];
		}
		usort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
		return $out;
	}

	/* ================================================================
	 * Simpan & pratinjau
	 * ================================================================ */

	private function doSave($request, $in) {
		$c = $request->getContext(); $cid = (int) $c->getId();
		$set = $this->clean((array) ($in['set'] ?? []));   // semua diperiksa dulu; bila satu salah, tidak ada yang tersimpan
		$opts = $this->theme->dashOptions(); $hero = $this->hero();
		$css = false;
		foreach ($set as $n => $v) {
			if (isset($opts[$n])) {
				if (strpos($n, 'ch') !== 0) $css = true;
				// OJS menghapus nilai kosong sehingga kembali ke bawaan; satu spasi berarti "memang dikosongkan"
				$this->theme->saveOption($n, $v === '' && (string) ($opts[$n]->default ?? '') !== '' ? ' ' : $v, $cid);
			} elseif (isset(self::EXTRAS[$n])) {
				$this->theme->updateSetting($cid, $n, $v, 'string');
			} elseif (strpos($n, 'hero.') === 0 && $hero) {
				$hero->updateSetting($cid, substr($n, 5), $v, is_bool($v) ? 'bool' : (is_int($v) ? 'int' : 'string'));
			}
		}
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
				if (!$this->hero() || !array_key_exists($k, JournalHeroPlugin::DEFAULTS)) continue;
				$def = JournalHeroPlugin::DEFAULTS[$k];
				$v = is_bool($def) ? (bool) $v : (is_int($def) ? max(0, (int) $v) : trim((string) $v));
				if (strpos($k, 'color') === 0 && !$this->isColor($v)) $err = 'Hero colours must be a code such as #0F2A4A.';
			} elseif (strpos($n, 'ctx.') === 0) {
				$c = Application::get()->getRequest()->getContext();
				if (!($k = $this->ctxKey($c, $n))) continue;
				$v = (string) $v; $type = $k[1] ? 'alt' : self::CTX[$k[0]];
				if ($type === 'alt') $v = trim(strip_tags($v));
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
				if ($n === 'chBoard') $v = json_encode($this->cleanBoard(json_decode($v, true)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
				elseif ($n === 'chFont' && !isset(self::FONTS[$v])) $err = 'Unknown font.';
				elseif (in_array($n, ['chFooterBg', 'chFooterLine'], true) && $v !== '' && !$this->isColor($v)) $err = 'Footer colours must be a code such as #030271.';
				elseif ($n === 'chCustomCss' && stripos($v, '</style') !== false) $err = 'Extra CSS cannot contain </style>.';
				elseif ($n === 'chBoardHomeCount') $v = (string) max(0, min(50, (int) $v));
				elseif (in_array($n, ['chBoardTeam', 'chBoardHome'], true)) $v = $v === 'on' ? 'on' : 'off';
			} else continue;
			if (!$err && is_string($v) && strlen($v) > 400000) $err = 'The text is too long.';
			if ($err) { if ($draft) continue; throw new CheesaDashError($err); }
			$out[$n] = $v;
		}
		return $out;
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
		foreach (array_slice(is_array($rows) ? $rows : [], 0, 200) as $r) {
			if (!is_array($r)) continue;
			$t = function ($k, $max = 250) use ($r) { return mb_substr(trim(strip_tags((string) ($r[$k] ?? ''))), 0, $max); };
			$p = ['name' => $t('name'), 'role' => $t('role'), 'aff' => $t('aff', 400), 'cc' => preg_match('/^[A-Z]{2}$/', $t('cc')) ? $t('cc') : '', 'photo' => self::cleanUrl($r['photo'] ?? '')];
			$orcid = $t('orcid');
			$p['orcid'] = preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', $orcid, $m) ? 'https://orcid.org/' . strtoupper($m[1]) : '';
			foreach (['scholar', 'scopus', 'sinta'] as $k) $p[$k] = preg_match('#^https?://[^\s"<>]+$#i', $t($k, 600)) ? $t($k, 600) : '';
			$p['other'] = implode("\n", array_filter(array_map('trim', explode("\n", (string) ($r['other'] ?? ''))), function ($u) { return preg_match('#^https?://[^\s"<>]+$#i', $u); }));
			if (implode('', $p) !== '') $out[] = $p;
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
	 * Halaman statis (memakai plugin Static Pages bawaan OJS)
	 * ================================================================ */

	private function pagesDao() { return PluginRegistry::getPlugin('generic', 'staticpagesplugin') ? DAORegistry::getDAO('StaticPagesDAO') : null; }

	private function pageUrl($request, $path) {
		$p = explode('/', $path); $page = array_shift($p); $op = array_shift($p);
		return $request->getDispatcher()->url($request, ROUTE_PAGE, null, $page, $op, $p ?: null);
	}

	private function pagesState($request) {
		$c = $request->getContext(); $dao = null;
		try { $dao = $this->pagesDao(); } catch (\Throwable $e) {}
		if (!$dao) return ['pagesOn' => false, 'pages' => [], 'parents' => [], 'templates' => [], 'locales' => []];
		list($menu, $parents, $links) = $this->menu($request);
		$pages = []; $paths = [];
		$it = $dao->getByContextId($c->getId());
		while ($p = $it->next()) {
			$url = $this->pageUrl($request, $p->getPath());
			$paths[strtolower($p->getPath())] = true;
			$pages[] = ['id' => (int) $p->getId(), 'path' => $p->getPath(), 'title' => (string) $p->getLocalizedTitle(), 'url' => $url, 'menu' => isset($links['path:' . strtolower($p->getPath())]) || isset($links[$url])];
		}
		usort($pages, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
		$tpl = [];
		foreach (CheesaThemePageTemplates::all() as $k => $t) {
			$has = false;
			foreach (array_merge([$k], $t['also']) as $x) if (isset($paths[strtolower($x)])) $has = true;
			$tpl[] = ['key' => $k, 'title' => $t['title'], 'exists' => $has];
		}
		$loc = [];
		$names = AppLocale::getAllLocales();
		foreach ((array) ($c->getSupportedFormLocales() ?: [$c->getPrimaryLocale()]) as $l) $loc[$l] = $names[$l] ?? $l;
		return ['pagesOn' => true, 'pages' => $pages, 'parents' => $menu ? $parents : [], 'hasMenu' => (bool) $menu, 'templates' => $tpl, 'locales' => $loc, 'primary' => $c->getPrimaryLocale()];
	}

	/** @return array [menu utama, [[id item, judul]...] tingkat atas, [alamat => item]] */
	private function menu($request) {
		$c = $request->getContext();
		$res = DAORegistry::getDAO('NavigationMenuDAO')->getByArea($c->getId(), 'primary');
		$menu = is_object($res) && method_exists($res, 'next') ? $res->next() : $res;
		if (!$menu) return [null, [], []];
		AppLocale::requireComponents(LOCALE_COMPONENT_PKP_COMMON, LOCALE_COMPONENT_APP_COMMON, LOCALE_COMPONENT_PKP_MANAGER, LOCALE_COMPONENT_APP_MANAGER);
		$top = []; $links = [];
		$items = DAORegistry::getDAO('NavigationMenuItemDAO');
		$as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO')->getByMenuId($menu->getId());
		while ($a = $as->next()) {
			$i = $items->getById($a->getMenuItemId());
			if (!$i) continue;
			if (!$a->getParentId()) {
				$title = (string) $i->getLocalizedTitle();
				if ($title === '' && $i->getTitleLocaleKey()) $title = __($i->getTitleLocaleKey());
				$top[] = ['id' => (int) $i->getId(), 'title' => strip_tags($title), 'seq' => (int) $a->getSequence()];
			}
			if ($i->getType() === NMI_TYPE_REMOTE_URL) $links[(string) $i->getLocalizedRemoteUrl()] = $i;
			elseif ($i->getPath()) $links['path:' . strtolower($i->getPath())] = $i;
		}
		usort($top, function ($a, $b) { return $a['seq'] - $b['seq']; });
		return [$menu, $top, $links];
	}

	private function findPage($request, $id) {
		$dao = $this->pagesDao();
		if (!$dao) throw new CheesaDashError('The Static Pages plugin is not enabled.');
		$p = $id ? $dao->getById((int) $id, (int) $request->getContext()->getId()) : null;
		if ($id && !$p) throw new CheesaDashError('This page no longer exists.');
		return [$dao, $p];
	}

	private function doPageGet($request, $in) {
		list(, $p) = $this->findPage($request, (int) ($in['id'] ?? 0));
		if (!$p) throw new CheesaDashError('This page no longer exists.');
		return ['page' => ['id' => (int) $p->getId(), 'path' => $p->getPath(), 'title' => (object) (array) $p->getTitle(null), 'content' => (object) (array) $p->getContent(null)]];
	}

	private function doPageSave($request, $in) {
		$c = $request->getContext(); $cid = (int) $c->getId();
		list($dao, $p) = $this->findPage($request, (int) ($in['id'] ?? 0));
		$path = trim((string) ($in['path'] ?? ''), " /");
		if (!preg_match('#^[a-zA-Z0-9/._-]+$#', $path)) throw new CheesaDashError('The page address can contain only letters, numbers, dots, slashes, underscores and hyphens.');
		$same = $dao->getByPath($cid, $path);
		if ($same && (!$p || (int) $same->getId() !== (int) $p->getId())) throw new CheesaDashError('The address /' . $path . ' is already used by another page.');
		if ((!$p || $p->getPath() !== $path) && in_array(strtolower(explode('/', $path)[0]), self::RESERVED, true)) throw new CheesaDashError('The address /' . $path . ' is used by OJS. Choose another address.');
		$locales = array_keys($this->pagesState($request)['locales']);
		$title = $p ? (array) $p->getTitle(null) : []; $content = $p ? (array) $p->getContent(null) : [];
		foreach ($locales as $l) {
			if (isset($in['title'][$l])) $title[$l] = trim(strip_tags((string) $in['title'][$l]));
			if (isset($in['content'][$l])) $content[$l] = (string) $in['content'][$l];
		}
		if (trim((string) ($title[$c->getPrimaryLocale()] ?? '')) === '') throw new CheesaDashError('The page needs a title.');
		$old = $p ? $p->getPath() : null;
		if (!$p) { $p = $dao->newDataObject(); $p->setContextId($cid); }
		$p->setPath($path); $p->setTitle($title, null); $p->setContent($content, null);
		if ($p->getId()) $dao->updateObject($p); else $dao->insertObject($p);
		if ($old !== null) {   // tautan menu buatan dashboard mengikuti alamat & judul baru
			list(, , $links) = $this->menu($request);
			$u = $this->pageUrl($request, $old);
			if (isset($links[$u])) {
				$i = $links[$u]; $new = $this->pageUrl($request, $path);
				foreach ($title as $l => $t) { if ($t !== '') { $i->setTitle($t, $l); $i->setRemoteUrl($new, $l); } }
				DAORegistry::getDAO('NavigationMenuItemDAO')->updateObject($i);
			}
		} elseif (isset($in['menu'])) $this->addToMenu($request, $p, $in['menu']);
		return ['id' => (int) $p->getId()] + $this->pagesState($request);
	}

	private function doPageCreate($request, $in) {
		$all = CheesaThemePageTemplates::all(); $c = $request->getContext(); $made = 0;
		list($dao) = $this->findPage($request, 0);
		$have = [];
		foreach ($this->pagesState($request)['templates'] as $t) if ($t['exists']) $have[$t['key']] = true;
		foreach ((array) ($in['keys'] ?? []) as $k) {
			if (!isset($all[$k]) || isset($have[$k])) continue;
			$p = $dao->newDataObject(); $p->setContextId((int) $c->getId()); $p->setPath($k);
			$p->setTitle([$c->getPrimaryLocale() => $all[$k]['title']], null);
			$p->setContent([$c->getPrimaryLocale() => CheesaThemePageTemplates::fill($all[$k]['html'], $c)], null);
			$dao->insertObject($p); $made++;
			$this->addToMenu($request, $p, $in['menu'] ?? 'none');
		}
		return ['made' => $made] + $this->pagesState($request);
	}

	private function doPageMenu($request, $in) {
		list(, $p) = $this->findPage($request, (int) ($in['id'] ?? 0));
		if (!$p) throw new CheesaDashError('This page no longer exists.');
		if (!empty($in['remove'])) {
			if (!$this->dropFromMenu($request, $p)) throw new CheesaDashError('This menu link was not made in the dashboard. Remove it under Website > Setup > Navigation.');
		} else $this->addToMenu($request, $p, $in['menu'] ?? 'none');
		return $this->pagesState($request);
	}

	private function doPageDelete($request, $in) {
		list($dao, $p) = $this->findPage($request, (int) ($in['id'] ?? 0));
		if (!$p) throw new CheesaDashError('This page no longer exists.');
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
		if (isset($links[$url])) return;
		$parent = 0;
		if ($where !== 'top') { foreach ($top as $t) if ($t['id'] === (int) $where) $parent = $t['id']; if (!$parent) throw new CheesaDashError('The parent menu was not found. Reload this page.'); }
		$items = DAORegistry::getDAO('NavigationMenuItemDAO'); $as = DAORegistry::getDAO('NavigationMenuItemAssignmentDAO');
		$i = $items->newDataObject(); $i->setContextId((int) $request->getContext()->getId()); $i->setType(NMI_TYPE_REMOTE_URL); $i->setPath('');
		foreach ((array) $p->getTitle(null) as $l => $t) if ((string) $t !== '') { $i->setTitle($t, $l); $i->setRemoteUrl($url, $l); }
		$items->insertObject($i);
		$seq = 0; $sib = $as->getByMenuIdAndParentId($menu->getId(), $parent);
		while ($s = $sib->next()) $seq = max($seq, (int) $s->getSequence() + 1);
		$a = $as->newDataObject(); $a->setMenuId($menu->getId()); $a->setMenuItemId($i->getId()); $a->setParentId($parent); $a->setSequence($seq);
		$as->insertObject($a);
	}

	private function dropFromMenu($request, $p) {
		list(, , $links) = $this->menu($request);
		$url = $this->pageUrl($request, $p->getPath());
		if (!isset($links[$url])) return false;
		DAORegistry::getDAO('NavigationMenuItemDAO')->deleteById($links[$url]->getId());
		return true;
	}
}

class CheesaDashError extends Exception {}
