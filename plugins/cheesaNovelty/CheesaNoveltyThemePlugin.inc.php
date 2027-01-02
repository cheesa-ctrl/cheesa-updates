<?php

/**
 * @file plugins/themes/cheesaNovelty/CheesaNoveltyThemePlugin.inc.php
 *
 * CHEESA Theme — child theme dari Default Theme OJS 3.3.
 * Tata letak 3 kolom bergaya portal jurnal modern (header + menu ikon, logo indeksasi,
 * tab Current Issue / Upcoming Issue, kartu artikel bergambar, panel tombol cepat,
 * Author Diversity dengan grafik batang) memakai warna CHEESA.
 */

import('lib.pkp.classes.plugins.ThemePlugin');
require_once(__DIR__ . '/classes/CheesaLicense.inc.php');
require_once(__DIR__ . '/classes/CheesaThemeArticleMeta.inc.php');
require_once(__DIR__ . '/classes/widgets/CheesaArticles.inc.php');
require_once(__DIR__ . '/classes/CheesaFigures.inc.php');
require_once(__DIR__ . '/classes/CheesaThemeDashboard.inc.php');
require_once(__DIR__ . '/classes/CheesaThemeBlocks.inc.php');
require_once(__DIR__ . '/classes/CheesaThemeBoard.inc.php');
require_once(__DIR__ . '/classes/CheesaThemePageTemplates.inc.php');
require_once(__DIR__ . '/classes/CheesaThemeHero.inc.php');
require_once(__DIR__ . '/classes/widgets/CheesaWidgets.inc.php');

class CheesaNoveltyThemePlugin extends ThemePlugin {

	/** @var array konfigurasi untuk script tema */
	private $_cfg = [];

	/**
	 * Tetap aktif saat instalasi/upgrade agar tidak memutus tampilan.
	 */
	public function isActive() {
		if (defined('SESSION_DISABLE_INIT')) return true;
		return parent::isActive();
	}

	/** @var string alasan lisensi tidak sah ('' = sah) */
	private $_license = null;

	private function license() {
		if ($this->_license === null) $this->_license = CheesaLicense::checkRequest(__DIR__);
		return $this->_license;
	}

	public function init() {
		$this->_loadDraft();   // hanya untuk ?chpreview=1 oleh pengelola jurnal
		$this->setParent('defaultthemeplugin');
		// Bila "Default Theme" dinonaktifkan di daftar plugin, OJS diam-diam tidak memuat tema induk
		// (gaya dasar, ikon, menu hilang). Muat langsung supaya tampilan tidak rusak.
		if (empty($this->parent)) {
			$default = PluginRegistry::loadPlugin('themes', 'default');
			if (is_a($default, 'ThemePlugin')) {
				$this->parent = $default;
				$default->init();
			}
		}
		// Lisensi: di domain/jurnal lain tema ini tampil seperti tema bawaan OJS (tanpa gaya & fitur CHEESA).
		if ($this->license()) return;
		$this->_widgets = new CheesaWidgets($this);
		$this->_adoptOldPlugins();

		/* ---------------- Opsi tema (Settings > Website > Appearance > Theme) ---------------- */
		$this->addOption('chNavy', 'FieldColor', [
			'label' => 'Main colour (navy)',
			'description' => 'Colour of the header, menu, block titles and buttons.',
			'default' => '#030271',
		]);
		$this->addOption('chAccent', 'FieldColor', [
			'label' => 'Accent colour (on white)',
			'description' => 'Article card icons, active lines, markers and highlights on white. The text colour on the accent (white or dark) is chosen automatically.',
			'default' => '#ed991f',
		]);
		$this->addOption('chHeaderAccent', 'FieldColor', [
			'label' => 'Header and menu highlight (on navy)',
			'description' => 'Other highlights on navy: article and page title bands, footer, Register button (dropdown) and hover. If it is too dark on the main colour, a lighter version is used automatically.',
			'default' => '#ed991f',
		]);
		$this->addOption('chLayout', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Page width',
			'options' => [
				['value' => 'full', 'label' => 'Full (header and content across the screen)'],
				['value' => 'wide', 'label' => 'Wide (up to 1440px, centred; does not widen when the browser is zoomed out)'],
				['value' => 'boxed', 'label' => 'Boxed (up to 1160px, the OJS default)'],
			],
			'default' => 'full',
		]);
		/* --- warna bagian header (masing-masing bisa dipilih sendiri) --- */
		$this->addOption('chIssnColor', 'FieldColor', [
			'label' => 'Header: ISSN numbers',
			'description' => 'Colour of the numbers in the Online ISSN and Print ISSN labels at the top right.',
			'default' => '#ffffff',
		]);
		$this->addOption('chMenuIconColor', 'FieldColor', [
			'label' => 'Header: menu icons',
			'description' => 'Colour of the icons before Home, Issue, Editorial Team and the other menu items.',
			'default' => '#ffffff',
		]);
		$this->addOption('chLoginBg', 'FieldColor', [
			'label' => 'Header: Login button / username (background)',
			'default' => '#ffffff',
		]);
		$this->addOption('chLoginText', 'FieldColor', [
			'label' => 'Header: Login button / username (text and icon)',
			'default' => '#111111',
		]);
		$this->addOption('chSearchBg', 'FieldColor', [
			'label' => 'Header: Search button',
			'description' => 'The button text colour (white or dark) is chosen automatically so that it stays readable.',
			'default' => '#1e88e5',
		]);
		$this->addOption('chMenuLine', 'FieldColor', [
			'label' => 'Header: line below the menu and active menu marker',
			'default' => '#1e88e5',
		]);
		$this->addOption('chLeftBlocks', 'FieldText', [
			'label' => 'LEFT column blocks (home page)',
			'description' => 'Titles of sidebar blocks, separated by commas, from top to bottom. Upper and lower case do not matter.',
			'default' => 'Additional Information, Journal Archive, Diversity of Authors',
		]);
		$this->addOption('chRightBlocks', 'FieldText', [
			'label' => 'RIGHT column blocks (home page)',
			'description' => 'Titles of sidebar blocks, separated by commas. Blocks that are not listed go to the bottom of the right column.',
			'default' => 'Submission Menu, CHEESA Profiles, Additional Menu, Visitors',
		]);
		$this->addOption('chSidebarPages', 'FieldTextarea', [
			'label' => 'Left sidebar blocks by page (except the home page)',
			'description' => 'One rule per line: page | block, block, ... Page = the part of the address after /cheesa/ (several allowed, separated by commas). * = all other pages. Block name = block title (Additional Information, Submission Menu, Published Volumes, Article Info, Actions, etc.). Leave empty for the default order.',
			'default' => "* | Additional Information, Actions\narticle/view | Article Info, Published Volumes\nissue | Published Volumes, Additional Information\nabout/submissions, authorguidelines | Submission Menu, Additional Information, Actions",
		]);
		$this->addOption('chCoverCard', 'FieldOptions', [
			'type' => 'radio',
			'label' => '"Journal Issue" card (issue cover) in the left column of the home page',
			'description' => 'The theme makes this card (not a separate plugin), so it is set here.',
			'options' => [['value' => 'on', 'label' => 'Show'], ['value' => 'off', 'label' => 'Hide']],
			'default' => 'on',
		]);
		$this->addOption('chCardStats', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Article cards: author countries and OJS statistics',
			'description' => 'Countries come from the Country metadata of the authors, views and downloads from the OJS statistics.',
			'options' => [['value' => 'on', 'label' => 'Show'], ['value' => 'off', 'label' => 'Hide']],
			'default' => 'on',
		]);
		$this->addOption('chCardCitations', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Article cards: Dimensions citation badge',
			'description' => 'The official Dimensions badge (number of citations) beside Downloads, for articles with a DOI.',
			'options' => [['value' => 'on', 'label' => 'Show'], ['value' => 'off', 'label' => 'Hide']],
			'default' => 'on',
		]);
		$this->addOption('chCorrEmail', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Corresponding author on the article page',
			'description' => 'Corresponding author = Primary Contact in the article metadata.',
			'options' => [
				['value' => 'on', 'label' => 'Mark, and link to the email of the author'],
				['value' => 'mark', 'label' => 'Mark only (email not shown)'],
			],
			'default' => 'on',
		]);
		$this->addOption('chArticleFacts', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Article page: process dates, editor, copyright and licence',
			'description' => 'Received, Revised, Accepted, Available online and Published (from the manuscript history), the handling editor(s), and the copyright and licence.',
			'options' => [
				['value' => 'on', 'label' => 'Show all'],
				['value' => 'noeditor', 'label' => 'Show without editor names'],
				['value' => 'off', 'label' => 'Hide'],
			],
			'default' => 'on',
		]);
		$this->addOption('chSubmitUrl', 'FieldText', [
			'label' => '"Submit Your Paper" button link',
			'description' => 'Leave empty to use the Submissions page of the journal. Type - to hide the button.',
			'default' => '',
		]);
		$this->addOption('chReviewerUrl', 'FieldText', [
			'label' => '"Become a Reviewer" button link',
			'description' => 'Leave empty to use the /rolereg page. Type - to hide the button.',
			'default' => '',
		]);
		$this->addOption('chRegisterMenu', 'FieldTextarea', [
			'label' => 'Register button in the header (for visitors who are not logged in)',
			'description' => 'First line: button text|URL. Later lines that start with a minus sign (-) become dropdown items, e.g. "- Author|https://..." and "- Editor/Reviewer|https://...". Leave empty to use only the OJS user menu. If the OJS user menu already has a Register item, this is not used, so it never appears twice.',
			'default' => "Register|https://journal-ft.unipma.ac.id/cheesa/auth-reg",
		]);
		$this->addOption('chSocial', 'FieldTextarea', [
			'label' => 'Social media (quick button panel)',
			'description' => 'One account per line: Name|URL. Known names: Instagram, Whatsapp, Facebook, Twitter, X, Youtube, Linkedin, Telegram, Email.',
			'default' => "Instagram|https://www.instagram.com/\nWhatsapp|https://wa.me/\nEmail|mailto:cheesa@unipma.ac.id",
		]);
		$this->addOption('chIndexing', 'FieldTextarea', [
			'label' => 'Indexing logos (carousel on the home page)',
			'description' => 'One logo per line: Name|logo image URL|link URL. Leave empty to build it automatically from the "CHEESA Profiles" block (shown as text labels).',
			'default' => '',
		]);
		$this->addOption('chIndexPos', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Place of the indexing logos',
			'options' => [
				['value' => 'info', 'label' => 'Above the journal information, across the page'],
				['value' => 'news', 'label' => 'Below the announcements'],
				['value' => 'issue', 'label' => 'Below the current issue'],
			],
			'default' => 'info',
		]);
		$this->addOption('chAnnView', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Announcements on the home page: layout',
			'options' => [
				['value' => 'slider', 'label' => 'Slider: one at a time, with arrows'],
				['value' => 'highlight', 'label' => 'Highlight: the newest one large, the others beside it'],
				['value' => 'cards', 'label' => 'Cards: two in a row'],
				['value' => 'list', 'label' => 'List: date and title only'],
			],
			'default' => 'slider',
		]);
		$this->addOption('chAnnAuto', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Announcement slider moves by itself',
			'options' => [['value' => 'on', 'label' => 'On'], ['value' => 'off', 'label' => 'Off']],
			'default' => 'on',
		]);
		$this->addOption('chUpcoming', 'FieldOptions', [
			'type' => 'radio',
			'label' => '"Upcoming Issue" tab on the home page',
			'options' => [
				['value' => 'on', 'label' => 'Show (the next unpublished issue and its scheduled articles)'],
				['value' => 'off', 'label' => 'Hide'],
			],
			'default' => 'on',
		]);
		$this->addOption('chHomeArticles', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Current Issue articles on the home page',
			'options' => [
				['value' => 'on', 'label' => 'Show as cards with images (portal style)'],
				['value' => 'off', 'label' => 'Hide (only the issue details and the See Current Issue button)'],
			],
			'default' => 'on',
		]);
		$this->addOption('chLegacy', 'FieldOptions', [
			'type' => 'radio',
			'label' => 'Older CHEESA code (stylesheet and script)',
			'description' => 'The older features (announcement slider, Journal Archive, flags, article tabs, Cite Article, country statistics, etc.) are part of the theme. If the older code is still in the Appearance settings, the same parts of the theme are skipped automatically.',
			'options' => [
				['value' => 'on', 'label' => 'Load from the theme (recommended)'],
				['value' => 'off', 'label' => 'Do not load (use only the code in the Appearance settings)'],
			],
			'default' => 'on',
		]);

		/* ---------------- Dashboard tema ---------------- */
		if ($this->_draft) $this->_optionValues = array_merge($this->getOptionValues(Application::get()->getRequest()->getContext()->getId()), array_intersect_key($this->_draft, $this->options));
		HookRegistry::register('TemplateManager::setupBackendPage', [$this, 'addDashboardMenu']);

		/* ---------------- Gaya ---------------- */
		$this->addStyle('cheesa-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@500;600;700;800&family=Noto+Serif:wght@400;700&display=swap', ['baseUrl' => '']);
		if ($this->getOption('chLegacy') !== 'off') {
			$this->addStyle('cheesa-legacy', 'styles/cheesa-legacy.css' . $this->_ver());
		}
		$this->addStyle('cheesa-theme', 'styles/cheesa-theme.css' . $this->_ver());

		$navy = $this->_color($this->getOption('chNavy'), '#030271');
		$accent = $this->_color($this->getOption('chAccent'), '#ed991f');
		// warna pilihan pengelola tetap dipakai; bila terlalu gelap di atas warna utama,
		// dipakai versi lebih terang dari warna yang SAMA (mis. biru -> biru muda) supaya ISSN, ikon & tombol terlihat
		$hl = $this->_lighten($this->_color($this->getOption('chHeaderAccent'), '#ed991f'), $navy, 4.5);
		if ($this->getOption('chLayout') === 'wide') {
			// seperti Penuh, tetapi lebarnya dibatasi dan diletakkan di tengah (header & footer berwarna tetap selebar layar)
			$this->addStyle('cheesa-wide', ':root body .pkp_structure_page{max-width:none!important;width:100%!important}'
				. '@media (min-width:992px){:root body .pkp_structure_head .pkp_head_wrapper,:root body .pkp_structure_content,:root body .pkp_structure_footer{width:auto!important;max-width:1440px!important;margin-left:auto!important;margin-right:auto!important;padding-left:clamp(16px,3vw,40px)!important;padding-right:clamp(16px,3vw,40px)!important;box-sizing:border-box!important}}', ['inline' => true]);
		} else if ($this->getOption('chLayout') !== 'boxed') {
			$this->addStyle('cheesa-full', ':root body .pkp_structure_page{max-width:none!important;width:100%!important}'
				. '@media (min-width:992px){:root body .pkp_structure_head .pkp_head_wrapper,:root body .pkp_structure_content,:root body .pkp_structure_footer{width:auto!important;max-width:none!important;margin-left:clamp(16px,4vw,80px)!important;margin-right:clamp(16px,4vw,80px)!important}}', ['inline' => true]);
		}
		$this->addStyle('cheesa-vars', ':root{--nv-navy:' . $navy . ';--nv-accent:' . $accent . ';--nv-on-accent:' . $this->_onColor($accent)
			. ';--nv-accent-base:' . $accent . ';--nv-on-accent-base:' . $this->_onColor($accent) . ';--nv-issn:' . $this->_color($this->getOption('chIssnColor'), '#ffffff')
			. ';--nv-mico:' . $this->_color($this->getOption('chMenuIconColor'), '#ffffff')
			. ';--nv-login-bg:' . $this->_color($this->getOption('chLoginBg'), '#ffffff')
			. ';--nv-login-fg:' . $this->_color($this->getOption('chLoginText'), '#111111')
			. ';--nv-search-bg:' . ($sb = $this->_color($this->getOption('chSearchBg'), '#1e88e5'))
			. ';--nv-search-fg:' . $this->_onColor($sb)
			. ';--nv-menu-line:' . $this->_color($this->getOption('chMenuLine'), '#1e88e5')
			. ';--nv-hl:' . $hl . ';--nv-on-hl:' . $this->_onColor($hl) . ';}', ['inline' => true]);
		$this->_dashStyles();
		if ($this->getOption('chHomeArticles') === 'off') {
			$this->addStyle('cheesa-hide-home-articles', ':root body .page_index_journal .current_issue .sections{display:none!important}', ['inline' => true]);
		}

		/* ---------------- Script ---------------- */
		$cfg = [
			'left' => $this->_list($this->getOption('chLeftBlocks')),
			'right' => $this->_list($this->getOption('chRightBlocks')),
			'quick' => $this->extra('chQuick') !== 'off',
			'cols' => $this->_homeCols(),
			'social' => $this->_lines($this->getOption('chSocial'), 2),
			'regMenu' => $this->_regMenu($this->getOption('chRegisterMenu')),
			'coverCard' => $this->getOption('chCoverCard') !== 'off',
			'cardCitations' => $this->getOption('chCardCitations') !== 'off',
			'indexing' => $this->_lines($this->getOption('chIndexing'), 3),
			'indexPos' => $this->getOption('chIndexPos') ?: 'info',
			'pickPos' => $this->extra('chPickPos'),
			'upcoming' => $this->getOption('chUpcoming') !== 'off',
			'sidebarPages' => $this->_rules($this->getOption('chSidebarPages')),
		];
		$this->_cfg = $cfg;
		// Konfigurasi script disusun saat halaman pembaca ditampilkan (bukan saat API/backend berjalan)
		HookRegistry::register('TemplateManager::display', [$this, 'addConfig']);
		if ($this->getOption('chLegacy') !== 'off') {
			$this->addScript('cheesa-legacy', 'js/cheesa-legacy.js' . $this->_ver());
		}
		$this->addScript('cheesa-theme', 'js/cheesa-theme.js' . $this->_ver());

		/* ---------------- Hero & widget sidebar (dulu plugin Journal Hero dan Journal Widgets) ---------------- */
		$this->_widgets->register();
		HookRegistry::register('TemplateManager::display', [new CheesaThemeHero($this), 'handleDisplay']);
		HookRegistry::register('LoadHandler', [$this, 'muteOldPlugins'], HOOK_SEQUENCE_CORE);

		if (!empty($_GET['cxprof'])) $this->_profInit();   // pengukur waktu server, hanya dengan ?cxprof=1
		if ($this->getOption('chCardStats') !== 'off') {
			HookRegistry::register('Templates::Issue::Issue::Article', [$this, 'addSummaryData']);
		}
		// halaman artikel: penulis (afiliasi + negara dari metadata Country) dan DOI
		HookRegistry::register('Templates::Article::Main', [$this, 'addArticleData']);
		// halaman artikel bertata letak "XML" (templates/frontend/pages/article.tpl) untuk SEMUA artikel;
		// plugin CHEESA Full Text hanya menambahkan isi teks lengkap bila DOCX sudah dikonversi
		HookRegistry::register('ArticleHandler::view', [$this, 'prepareArticlePage']);

		HookRegistry::register('TemplateManager::display', [$this, 'addBoard']);
		HookRegistry::register('Templates::Index::journal', [$this, 'addAnnouncements']);
		if ($this->extra('chPick') === 'on') HookRegistry::register('Templates::Index::journal', [$this, 'addPicks']);
		if ($this->extra('chFig') === 'on') HookRegistry::register('Templates::Index::journal', [$this, 'addFigures']);
		if ($this->extra('chBoardHome') === 'on') HookRegistry::register('Templates::Index::journal', [$this, 'addHomeBoard']);

		/* ---------------- Upcoming Issue (dikirim tersembunyi, disusun jadi tab oleh script) ---------------- */
		if ($this->getOption('chUpcoming') !== 'off') {
			HookRegistry::register('Templates::Index::journal', [$this, 'addUpcomingIssue']);
		}
	}

	/**
	 * Pengukur waktu (diagnosa kecepatan): ?cxprof=1 menambahkan komentar HTML di akhir halaman berisi
	 * waktu total PHP, waktu menyusun tampilan, waktu semua plugin di kartu artikel, dan jumlah/waktu query database.
	 */
	private $_prof = ['t0' => 0, 'render' => 0, 'card' => 0, 'cards' => 0, 'mine' => 0, 'cardStart' => 0];
	private function _profInit() {
		$this->_prof['t0'] = isset($_SERVER['REQUEST_TIME_FLOAT']) ? $_SERVER['REQUEST_TIME_FLOAT'] : microtime(true);
		$self = $this;
		$first = defined('HOOK_SEQUENCE_CORE') ? HOOK_SEQUENCE_CORE : 0;
		$last = defined('HOOK_SEQUENCE_LAST') ? HOOK_SEQUENCE_LAST : 768;
		HookRegistry::register('TemplateManager::display', function () use ($self) { if (!$self->_prof['render']) $self->_prof['render'] = microtime(true); return false; }, $first);
		HookRegistry::register('Templates::Issue::Issue::Article', function () use ($self) { $self->_prof['cardStart'] = microtime(true); return false; }, $first);
		HookRegistry::register('Templates::Issue::Issue::Article', function () use ($self) { $self->_prof['card'] += microtime(true) - $self->_prof['cardStart']; $self->_prof['cards']++; return false; }, $last);
		register_shutdown_function(function () use ($self) {
			$p = $self->_prof; $now = microtime(true);
			$q = '';
			try {
				$conn = class_exists('Illuminate\Database\Capsule\Manager') ? \Illuminate\Database\Capsule\Manager::connection() : null;
				if ($conn && method_exists($conn, 'getQueryLog')) {
					$log = $conn->getQueryLog(); $qt = 0; $slow = [];
					$shape = [];
					foreach ($log as $l) {
						$qt += $l['time']; if ($l['time'] > 20) $slow[] = round($l['time']) . 'ms ' . substr(preg_replace('/\s+/', ' ', $l['query']), 0, 90);
						$k = substr(preg_replace(['/\s+/', '/\b\d+\b/', "/'[^']*'/", '/(\?\s*,\s*)+\?/'], [' ', '?', '?', '?,?'], $l['query']), 0, 110);
						if (!isset($shape[$k])) $shape[$k] = [0, 0]; $shape[$k][0]++; $shape[$k][1] += $l['time'];
					}
					uasort($shape, function ($a, $b) { return $b[0] - $a[0]; });
					$top = []; foreach (array_slice($shape, 0, 14, true) as $k => $v) $top[] = $v[0] . 'x ' . round($v[1]) . 'ms: ' . $k;
					$q = ' | db ' . count($log) . ' query ' . round($qt) . 'ms' . ($slow ? ' | lambat: ' . implode(' ;; ', array_slice($slow, 0, 8)) : '')
						. "\n   TERBANYAK:\n   " . implode("\n   ", $top);
				}
			} catch (\Throwable $e) {}
			echo "\n<!-- cx-prof: total " . round(($now - $p['t0']) * 1000) . 'ms'
				. ' | sebelum-tampil ' . ($p['render'] ? round(($p['render'] - $p['t0']) * 1000) : '?') . 'ms'
				. ' | menyusun-tampilan ' . ($p['render'] ? round(($now - $p['render']) * 1000) : '?') . 'ms'
				. ' | kartu ' . $p['cards'] . 'x semua-plugin ' . round($p['card'] * 1000) . 'ms'
				. ' | tema-kartu ' . round($p['mine'] * 1000) . 'ms'
				. str_replace('--', '- -', $q) . " -->\n";
		});
		try { if (class_exists('Illuminate\Database\Capsule\Manager')) \Illuminate\Database\Capsule\Manager::connection()->enableQueryLog(); } catch (\Throwable $e) {}
	}

	/** Hook TemplateManager::display — hanya untuk halaman pembaca (PageRouter). */
	public function addConfig($hookName, $args) {
		static $done = false;
		if ($done) return false;
		try {
			$request = Application::get()->getRequest();
			if (!$request || !is_a($request->getRouter(), 'PKPPageRouter') || !$request->getContext()) return false;
			$done = true;
			$cfg = $this->_cfg;
			$cfg['searchUrl'] = $request->url(null, 'search', 'search');
			$cfg['announcementUrl'] = $request->url(null, 'announcement');
			$cfg['base'] = $request->url(null, 'index');
			$cfg['submitUrl'] = $this->quickUrl('chSubmitUrl', $request);
			$cfg['reviewerUrl'] = $this->quickUrl('chReviewerUrl', $request);
			// Tautan Login / pengguna dibuat dari server agar selalu tampil di header
			$user = $request->getUser();
			if ($user) {
				$cfg['user'] = [
					'name' => $user->getUsername(),
					'links' => [
						['Dashboard', $request->url(null, 'submissions')],
						['View Profile', $request->url(null, 'user', 'profile')],
					],
				];
				try {
					import('lib.pkp.classes.security.Validation');
					if (class_exists('Validation') && Validation::isSiteAdmin()) $cfg['user']['links'][] = ['Administration', $request->url('index', 'admin')];
				} catch (\Throwable $e) {}
				$cfg['user']['links'][] = ['Logout', $request->url(null, 'login', 'signOut')];
			} else {
				$cfg['user'] = [
					'name' => '',
					'links' => [
						['Login', $request->url(null, 'login')],
						['Register', $request->url(null, 'user', 'register')],
					],
				];
			}
			if (!empty($_GET['chpreview'])) $cfg['preview'] = true;
			elseif ($user && CheesaThemeDashboard::canUse($request)) $cfg['dash'] = CheesaThemeDashboard::url($request, $this);
			$args[0]->addJavaScript('cheesa-config', 'window.CHEESA_CFG=' . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';',
				['inline' => true, 'contexts' => 'frontend', 'priority' => STYLE_SEQUENCE_CORE]);
		} catch (\Throwable $e) {
			error_log('CHEESA Theme config: ' . $e->getMessage());
		}
		return false;
	}

	public function getDisplayName() {
		return 'CHEESA Theme';
	}

	/* ================================================================
	 * Dashboard tema (classes/CheesaThemeDashboard.inc.php)
	 * ================================================================ */

	/** Opsi Default Theme yang diatur dari dashboard. */
	const BASE_OPTIONS = ['typography', 'baseColour', 'showDescriptionInJournalIndex', 'useHomepageImageAsHeader'];

	/** @var array nilai belum disimpan yang sedang dipratinjau */
	private $_draft = [];

	public function licenseReason() { return $this->license(); }
	public function version() { return ltrim(str_replace('?v=', '', $this->_ver())); }
	/** Semua opsi tema: Default Theme lebih dulu, lalu CHEESA. */
	public function dashOptions() { return parent::getOptionsConfig(); }

	/**
	 * Isian tema dipindah ke dashboard: di Appearance > Theme yang tampil hanya tautannya.
	 * Pengguna yang tidak bisa membuka dashboard (dan tema tanpa lisensi) tetap melihat isian biasa.
	 */
	public function getOptionsConfig() {
		$request = Application::get()->getRequest();
		// peran setingkat manajer lain (mis. Production Editor) tidak boleh mengubah tema
		if (!$this->license() && CheesaThemeDashboard::isOther($request)) return ['chDashboardLink' => new \PKP\components\forms\FieldHTML('chDashboardLink', [
			'label' => 'Appearance settings', 'description' => '<p>Only Journal Managers and Journal Editors can change the theme.</p>'])];
		if ($this->license() || !CheesaThemeDashboard::canUse($request)) return parent::getOptionsConfig();
		$url = htmlspecialchars(CheesaThemeDashboard::url($request, $this), ENT_QUOTES, 'UTF-8');
		return ['chDashboardLink' => new \PKP\components\forms\FieldHTML('chDashboardLink', [
			'label' => 'Appearance settings',
			'description' => '<p>Colours, fonts, logo, images, footer, sidebar and every other appearance setting are in the Theme Dashboard.</p><p><a class="pkpButton" href="' . $url . '">Open Theme Dashboard</a></p>',
		])];
	}

	/** Data tambahan dari dashboard; draf didahulukan saat pratinjau. */
	public function extra($name) {
		if (array_key_exists($name, $this->_draft)) return (string) $this->_draft[$name];
		$c = Application::get()->getRequest()->getContext();
		$v = $c ? $this->getSetting($c->getId(), $name) : null;
		if ($v === null && $c && $name === 'chBoard') return $this->oldBoard($c->getId());
		if ($v === null && $c && $name === 'chFigOwn') return CheesaFigures::oldOwn($c->getData('additionalHomeContent', $c->getPrimaryLocale()));
		return $v === null ? CheesaThemeDashboard::EXTRAS[$name] : CheesaThemeDashboard::unpack($v);
	}

	/* ---------- Hero & widget (dulu dua plugin terpisah) ---------- */

	/** @var CheesaWidgets */
	private $_widgets;
	public function widgets() { return $this->_widgets ?: ($this->_widgets = new CheesaWidgets($this)); }

	private $_articles = [];
	public function articles($contextId) { return $this->_articles[(int) $contextId] ?? ($this->_articles[(int) $contextId] = new CheesaArticles($this, $contextId)); }

	public function previewing() { return (bool) $this->_draft; }
	public function draftValue($key) { return $this->_draft[$key] ?? null; }
	public function assetUrl($request, $file) { return $request->getBaseUrl() . '/' . $this->getPluginPath() . '/' . $file . $this->_ver(); }

	/** Selama daftar Editors belum pernah diisi, dipakai daftar lama dari Journal Widgets. */
	public function oldBoard($contextId) {
		$old = $this->widgets()->oldBoard($contextId);
		return $old ? json_encode($old, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '[]';
	}

	/** Halaman editor: yang dipilih di dashboard, atau Editorial Team bawaan OJS. */
	public function boardUrl($request) { return $this->widgets()->resolveUrl($this->extra('chBoardPage') ?: 'about/editorialTeam', $request); }

	/** Tautan tombol cepat; kosong = tombol disembunyikan. */
	public function quickUrl($name, $request) {
		$v = trim((string) $this->getOption($name));
		if ($v === '-') return '';
		return $this->widgets()->resolveUrl($v !== '' ? $v : ($name === 'chSubmitUrl' ? 'about/submissions' : 'rolereg'), $request);
	}

	/**
	 * Sekali per jurnal: hero tetap menyala bila plugin Journal Hero menyala, dan tombol cepat / media sosial
	 * yang selama ini tampil dari Journal Widgets menjadi isian tema. Pengaturan lama tidak dihapus.
	 */
	private function _adoptOldPlugins() {
		try {
			$c = Application::get()->getRequest()->getContext();
			if (!$c || $this->getSetting($cid = (int) $c->getId(), 'chMerged') !== null) return;
			if ($this->getSetting($cid, 'chHero') === null) {
				$this->updateSetting($cid, 'chHero', DAORegistry::getDAO('PluginSettingsDAO')->getSetting($cid, CheesaThemeHero::STORE, 'enabled') ? 'on' : 'off', 'string');
			}
			if (in_array('journalwidgetactions', (array) $c->getData('sidebar'), true)) {
				foreach ($this->_widgets->oldQuick($cid) as $n => $v) $this->updateSetting($cid, $n, $v === '' ? ' ' : $v, 'string');
			}
			$this->updateSetting($cid, 'chMerged', '1', 'string');
		} catch (\Throwable $e) { error_log('CHEESA Theme adopt: ' . $e->getMessage()); }
	}

	/** Susunan kolom beranda dari dashboard: [[kiri], [kanan]] berisi nama blok; null = belum diatur, dipakai judul di chLeftBlocks/chRightBlocks. */
	private function _homeCols() {
		$v = $this->extra('chHomeCols');
		if (strpos($v, '|') === false) return null;
		return array_map(function ($x) { return array_values(array_filter(explode(',', $x), 'strlen')); }, explode('|', $v, 2));
	}

	/** Sama dengan displaySidebar() bawaan OJS, ditambah penanda nama blok (komentar HTML) untuk script kolom. */
	public function displaySidebar($hookName, $args) {
		$output =& $args[2];
		$request = Application::get()->getRequest(); $c = $request->getContext();
		$names = $c ? $c->getData('sidebar') : $request->getSite()->getData('sidebar');
		$plugins = $names ? PluginRegistry::loadCategory('blocks', true) : [];
		$edit = $c && $this->_draft ? (new CheesaThemeDashboard($this))->blockSet($c, $this->_draft) : [];
		foreach ((array) $names as $n) {
			if (is_string($n) && isset($edit[$n]) && !empty($plugins[$n]) && is_a($plugins[$n], 'CustomBlockPlugin')) $plugins[$n] = CheesaThemeBlocks::preview($plugins[$n], $edit[$n]);
			if (is_string($n) && !empty($plugins[$n])) $output .= '<!--chb:' . str_replace(['--', '>'], '', $n) . '-->' . $plugins[$n]->getContents($args[1], $request);
		}
		return false;
	}

	/** Bila kedua plugin lama masih aktif, tampilannya tidak dikeluarkan dua kali. */
	public function muteOldPlugins($hookName, $args) {
		$hooks =& HookRegistry::getHooks();
		foreach ($hooks['Templates::Common::Sidebar'] ?? [] as $seq => $list) foreach ($list as $i => $cb) {
			if (is_array($cb) && is_a($cb[0], 'PKPTemplateManager') && $cb[1] === 'displaySidebar') $hooks['Templates::Common::Sidebar'][$seq][$i] = [$this, 'displaySidebar'];
		}
		foreach ($hooks['TemplateManager::display'] ?? [] as $seq => $list) foreach ($list as $i => $cb) {
			if (is_array($cb) && is_object($cb[0]) && in_array(get_class($cb[0]), ['JournalHeroPlugin', 'JournalWidgetsPlugin'], true)) unset($hooks['TemplateManager::display'][$seq][$i]);
		}
		// pratinjau kode plugin Custom Header yang belum disimpan
		if (isset($this->_draft['code.header'])) HookRegistry::register('TemplateManager::display', function ($h, $a) { $a[0]->addHeader('custom', $this->_draft['code.header']); return false; }, HOOK_SEQUENCE_LAST);
		if (isset($this->_draft['code.footer'])) {
			foreach ($hooks['Templates::Common::Footer::PageFooter'] ?? [] as $seq => $list) foreach ($list as $i => $cb) {
				if (is_array($cb) && is_object($cb[0]) && get_class($cb[0]) === 'CustomHeaderPlugin') unset($hooks['Templates::Common::Footer::PageFooter'][$seq][$i]);
			}
			HookRegistry::register('Templates::Common::Footer::PageFooter', function ($h, $a) { $a[2] .= $this->_draft['code.footer']; return false; });
		}
		return false;
	}

	private function _loadDraft() {
		if (empty($_GET['chpreview'])) return;
		try {
			$request = Application::get()->getRequest(); $c = $request->getContext();
			if (!$c) return;
			$dash = new CheesaThemeDashboard($this);
			$this->_draft = $dash->readDraft($request);
			if (!$this->_draft) return;
			// opsi Default Theme harus sudah terisi sebelum tema induk dimuat
			if (($p = PluginRegistry::getPlugin('themes', 'defaultthemeplugin')) && is_a($p, 'ThemePlugin')) {
				$base = array_intersect_key($this->_draft, array_flip(self::BASE_OPTIONS));
				if ($base) $p->_optionValues = array_merge((array) DAORegistry::getDAO('PluginSettingsDAO')->getPluginSettings($c->getId(), $p->getName()), $base);
			}
			// logo, gambar, footer, sidebar, stylesheet: hanya di memori untuk permintaan ini
			$put = function () use ($dash, $request) {
				$c = $request->getContext();
				if ($c) foreach ($dash->ctxParams($c, $this->_draft) as $k => $v) $c->setData($k, is_array($v) ? array_filter($v, function ($x) { return $x !== null; }) : $v);
				return false;
			};
			$put();
			HookRegistry::register('LoadHandler', $put);   // OJS memuat ulang data jurnal setelah plugin generic dimuat
		} catch (\Throwable $e) { error_log('CHEESA Theme preview: ' . $e->getMessage()); }
	}

	/** Font, warna footer, dan CSS tambahan dari dashboard. */
	private function _dashStyles() {
		$f = CheesaThemeDashboard::FONTS[$this->extra('chFont')] ?? null;
		if ($f && $f[1]) $this->addStyle('cheesa-font-extra', 'https://fonts.googleapis.com/css2?family=' . $f[1] . '&display=swap', ['baseUrl' => '']);
		$css = $f && $f[2] ? ':root{--nv-sans:' . $f[2] . ',Arial,sans-serif}:root body{font-family:var(--nv-sans)}' : '';
		if (($bg = $this->_color($this->extra('chFooterBg'), '')) !== '') {
			$css .= ':root body .pkp_structure_footer_wrapper{background:' . $bg . '!important}';
			if ($this->_contrast($bg, '#26283d') > $this->_contrast($bg, '#ffffff')) $css .= ':root body .pkp_structure_footer_wrapper{--ft-ink:#26283d;--ft-strong:#0d0f2b;--ft-line:rgba(0,0,0,.18);--ft-link:#0d0f2b;--ft-num:grayscale(1) contrast(2.6) invert(1);--ft-mix:multiply;--nv-accent:#0d0f2b}';
		}
		if (($ln = $this->_color($this->extra('chFooterLine'), '')) !== '') $css .= ':root body .pkp_structure_footer_wrapper{border-top-color:' . $ln . '!important}';
		$css .= str_ireplace('</style', '', $this->extra('chCustomCss'));
		if (trim($css) !== '') $this->addStyle('cheesa-dash', $css, ['inline' => true]);
	}

	/** Hook TemplateManager::display — kartu di halaman tim editorial, dan pratinjau footer. */
	public function addBoard($hookName, $args) {
		try {
			if ($args[1] === 'frontend/pages/editorialTeam.tpl' && $this->extra('chBoardTeam') === 'on' && ($rows = CheesaThemeBoard::rows($this->extra('chBoard')))) {
				$args[0]->assign('chBoardHtml', CheesaThemeBoard::page($rows, function ($cc) { return $this->_countryName($cc); }));
			}
			// Halaman buatan sendiri (Navigation atau Static Pages) yang dipilih di dashboard: isinya diganti kartu; teks aslinya tetap tersimpan
			if (preg_match('#(navigationMenuItemViewContent|staticPages.*content)\.tpl$#', $args[1])) {
				$request = Application::get()->getRequest(); $op = $request->getRequestedOp();
				$path = implode('/', array_merge([$request->getRequestedPage()], $op === 'index' || !$op ? [] : [$op], (array) $request->getRequestedArgs()));
				foreach (['chBoardPage' => 'chBoard', 'chReviewersPage' => 'chReviewers'] as $k => $list) {
					if (($p = $this->extra($k)) === '' || strcasecmp($p, $path) || !($rows = CheesaThemeBoard::rows($this->extra($list)))) continue;
					$args[0]->assign('content', '<div class="ch-board cx-off' . ($list === 'chReviewers' ? ' is-reviewers' : '') . '">' . CheesaThemeBoard::page($rows, function ($cc) { return $this->_countryName($cc); }, $list === 'chReviewers') . '</div>');
					break;
				}
			}
			// Gaya dasar (LESS) biasanya dari cache; saat pratinjau disusun langsung dari nilai draf
			if (array_intersect_key($this->_draft, ['typography' => 1, 'baseColour' => 1])) foreach (['stylesheet', 'font'] as $n) {
				$st = $this->parent->getStyle($n);
				if (!$st || substr($st['style'], -5) !== '.less') continue;
				$arg = array_intersect_key($st, ['baseUrl' => 1, 'addLess' => 1, 'addLessVariables' => 1]);
				unset($st['style']);
				$args[0]->addStyleSheet($n, $args[0]->compileLess($n, $this->parent->getStyle($n)['style'], $arg), ['inline' => true] + $st);
			}
		} catch (\Throwable $e) { error_log('CHEESA Theme board: ' . $e->getMessage()); }
		return false;
	}

	/**
	 * Hook Templates::Index::journal — pengumuman beranda dengan tampilan pilihan pengelola.
	 * Daftar dan jumlahnya tetap dari OJS; setelah ditampilkan di sini, daftar bawaan di template dimatikan.
	 */
	public function addAnnouncements($hookName, $args) {
		$smarty = $args[1]; $output =& $args[2];
		try {
			$n = (int) $smarty->getTemplateVars('numAnnouncementsHomepage');
			$list = $smarty->getTemplateVars('announcements');
			if ($list instanceof \Traversable) $list = iterator_to_array($list, false);
			if ($n < 1 || !is_array($list) || !$list) return false;
			$view = $this->getOption('chAnnView');
			$tm = TemplateManager::getManager(Application::get()->getRequest());
			$tm->assign([
				'chItems' => array_slice(array_values($list), 0, $n),
				'chView' => in_array($view, ['highlight', 'cards', 'list'], true) ? $view : 'slider',
				'chAuto' => $this->getOption('chAnnAuto') !== 'off',
				'chItemTpl' => $this->getTemplateResource('announcementItem.tpl'),
			]);
			$output .= $tm->fetch($this->getTemplateResource('announcements.tpl'));
			$smarty->assign('numAnnouncementsHomepage', 0);
		} catch (\Throwable $e) { error_log('CHEESA Theme announcements: ' . $e->getMessage()); }
		return false;
	}

	/** Hook Templates::Index::journal — Editorial Pick; letaknya diatur script (chPickPos). */
	public function addPicks($hookName, $args) {
		$output =& $args[2]; $request = Application::get()->getRequest();
		try { if ($c = $request->getContext()) $output .= $this->articles($c->getId())->picks($request); } catch (\Throwable $e) { error_log('CHEESA Theme picks: ' . $e->getMessage()); }
		return false;
	}

	/** Hook Templates::Index::journal — kotak angka jurnal dari statistik OJS. */
	public function addFigures($hookName, $args) {
		$output =& $args[2];
		try { if ($c = Application::get()->getRequest()->getContext()) $output .= (new CheesaFigures($this))->html($c->getId()); } catch (\Throwable $e) { error_log('CHEESA Theme figures: ' . $e->getMessage()); }
		return false;
	}

	/** Hook Templates::Index::journal — kartu dewan editor di beranda (letaknya diatur script tema). */
	public function addHomeBoard($hookName, $args) {
		$output =& $args[2];
		try {
			$rows = CheesaThemeBoard::rows($this->extra('chBoard'));
			if (!$rows) return false;
			$n = (int) $this->extra('chBoardHomeCount');
			$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
			$output .= '<section class="ch-board ch-board-home"><div class="ch-board-head"><h2>' . $h($this->extra('chBoardTitle') ?: 'Editorial Board') . '</h2>'
				. ($n && count($rows) > $n ? '<a href="' . $h($this->boardUrl(Application::get()->getRequest())) . '">View all</a>' : '') . '</div>'
				. CheesaThemeBoard::cards($n ? array_slice($rows, 0, $n) : $rows, function ($cc) { return $this->_countryName($cc); }) . '</section>';
		} catch (\Throwable $e) { error_log('CHEESA Theme home board: ' . $e->getMessage()); }
		return false;
	}

	/** Menu "CHEESA Plugin > Dashboard tema" di dasbor OJS. */
	public function addDashboardMenu($hookName, $args) {
		try {
			$request = Application::get()->getRequest();
			if (!CheesaThemeDashboard::canUse($request)) return false;
			$tm = TemplateManager::getManager($request);
			// Isian Appearance > Setup dan Advanced sudah ada di dashboard; tabnya disembunyikan selama tema ini aktif
			$tm->addStyleSheet('cheesaAppearanceTabs', '#appearance [id="appearance-setup-button"],#appearance [id="advanced-button"]{display:none}', ['inline' => true, 'contexts' => 'backend']);
			$menu = $tm->getState('menu');
			if (!is_array($menu)) return false;
			if (!isset($menu['cheesaPlugin'])) {
				$parent = ['name' => 'CHEESA Plugin', 'submenu' => []]; $new = []; $placed = false;
				foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'announcements') { $new['cheesaPlugin'] = $parent; $placed = true; } }
				if (!$placed) $new['cheesaPlugin'] = $parent;
				$menu = $new;
			}
			if (!isset($menu['cheesaPlugin']['submenu']) || !is_array($menu['cheesaPlugin']['submenu'])) $menu['cheesaPlugin']['submenu'] = [];
			$menu['cheesaPlugin']['submenu']['themeDashboard'] = ['name' => 'Theme Dashboard', 'url' => CheesaThemeDashboard::url($request, $this), 'isCurrent' => false];
			$tm->setState(['menu' => $menu]);
		} catch (\Throwable $e) { error_log('CHEESA Theme menu: ' . $e->getMessage()); }
		return false;
	}

	/** Tautan "Dashboard tema" di daftar plugin. */
	public function getActions($request, $actionArgs) {
		$actions = parent::getActions($request, $actionArgs);
		if (!$this->getEnabled() || !$request->getContext()) return $actions;
		import('lib.pkp.classes.linkAction.LinkAction');
		import('lib.pkp.classes.linkAction.request.RedirectAction');
		array_unshift($actions, new LinkAction('dashboard', new RedirectAction(CheesaThemeDashboard::url($request, $this)), 'Theme dashboard', null));
		return $actions;
	}

	public function manage($args, $request) {
		(new CheesaThemeDashboard($this))->handle($request);
	}

	public function getDescription() {
		return 'Tema 3 kolom bergaya portal jurnal modern untuk CHEESA: menu ikon, logo indeksasi, tab Current/Upcoming Issue, kartu artikel bergambar, panel tombol cepat, dan Author Diversity.' . CheesaLicense::notice($this->license());
	}

	/**
	 * Hook Templates::Index::journal — menambahkan terbitan berikutnya (belum terbit) di beranda.
	 */
	public function addUpcomingIssue($hookName, $args) {
		$output =& $args[2];
		try {
			$request = Application::get()->getRequest();
			$context = $request->getContext();
			if (!$context) return false;

			$issueDao = DAORegistry::getDAO('IssueDAO');
			$result = $issueDao->getUnpublishedIssues($context->getId());
			$issue = null; $best = '';
			while ($candidate = $result->next()) {
				// Ambil terbitan belum-terbit yang paling dekat (nomor terkecil setelah terbitan terakhir)
				$k = sprintf('%05d-%05d-%05d', (int) $candidate->getYear(), (int) $candidate->getVolume(), (int) $candidate->getNumber());
				if (!$issue || $k < $best) { $issue = $candidate; $best = $k; }
			}

			$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
			$html = '<section class="ch-upcoming" hidden aria-label="Upcoming Issue">';

			if (!$issue) {
				$html .= '<p class="ch-up-empty">No upcoming issue has been scheduled yet.</p></section>';
				$output .= $html;
				return false;
			}

			$cover = method_exists($issue, 'getLocalizedCoverImageUrl') ? $issue->getLocalizedCoverImageUrl() : '';
			$html .= '<div class="ch-up-head">';
			if ($cover) $html .= '<img class="ch-up-cover" src="' . $h($cover) . '" alt="">';
			$html .= '<div><div class="ch-up-title">' . $h($issue->getIssueIdentification()) . '</div>';
			$html .= '<div class="ch-up-note">Preview — this issue has not been published yet.</div>';
			$desc = $issue->getLocalizedDescription();
			if ($desc) $html .= '<div class="ch-up-desc">' . strip_tags($desc, '<p><br><strong><em><b><i>') . '</div>';
			$html .= '</div></div>';

			$sectionDao = DAORegistry::getDAO('SectionDAO');
			$submissions = Services::get('submission')->getMany([
				'contextId' => $context->getId(),
				'issueIds' => [$issue->getId()],
				'status' => [defined('STATUS_SCHEDULED') ? STATUS_SCHEDULED : 5, defined('STATUS_QUEUED') ? STATUS_QUEUED : 1],
				'count' => 50,
			]);
			$items = '';
			foreach ($submissions as $submission) {
				$pub = $submission->getCurrentPublication();
				if (!$pub || (int) $pub->getData('issueId') !== (int) $issue->getId()) continue;
				$section = $pub->getData('sectionId') ? $sectionDao->getById($pub->getData('sectionId')) : null;
				$names = [];
				foreach ((array) $pub->getData('authors') as $author) $names[] = $author->getFullName();
				$items .= '<li class="ch-up-item">'
					. ($section ? '<span class="ch-up-sec">' . $h($section->getLocalizedTitle()) . '</span>' : '')
					. '<div class="ch-up-art">' . $h($pub->getLocalizedFullTitle()) . '</div>'
					. ($names ? '<div class="ch-up-au"><i class="fa fa-users" aria-hidden="true"></i> ' . $h(implode(', ', $names)) . '</div>' : '')
					. '</li>';
			}
			$html .= $items ? '<h3 class="ch-up-h">Scheduled Articles</h3><ul class="ch-up-list">' . $items . '</ul>'
			                : '<p class="ch-up-empty">Articles for this issue are being prepared.</p>';
			$html .= '</section>';
			$output .= $html;
		} catch (\Throwable $e) {
			// Jangan pernah merusak beranda karena fitur tambahan ini
			error_log('CHEESA Theme upcoming issue: ' . $e->getMessage());
		}
		return false;
	}


	/**
	 * Hook Templates::Issue::Issue::Article — data kartu artikel dari database OJS:
	 * penulis (afiliasi, negara dari metadata Country, ORCID), DOI, Views (abstrak) & Downloads (galley).
	 */
	public function addSummaryData($hookName, $args) {
		$t = microtime(true);
		try { return $this->_addSummaryData($args); } finally { $this->_prof['mine'] += microtime(true) - $t; }
	}
	private function _addSummaryData($args) {
		$smarty = $args[1]; $output =& $args[2];
		try {
			$article = $smarty->getTemplateVars('article');
			if (!$article || !method_exists($article, 'getCurrentPublication')) return false;
			$pub = $article->getCurrentPublication();
			$authors = [];
			foreach ((array) $pub->getData('authors') as $a) {
				$cc = strtoupper((string) $a->getData('country'));
				$authors[] = [
					'name' => $a->getFullName(),
					'aff' => trim((string) $a->getLocalizedData('affiliation')),
					'cc' => $cc,
					'country' => $cc ? $this->_countryName($cc) : '',
					'orcid' => (string) $a->getData('orcid'),
				];
			}
			$m = $this->_issueMetrics($smarty, $article->getId());
			$data = [
				'authors' => $authors,
				'doi' => (string) $pub->getStoredPubId('doi'),
				'views' => $m['views'], 'downloads' => $m['downloads'],
				'date' => $pub->getData('datePublished') ? date('Y-m-d', strtotime($pub->getData('datePublished'))) : '',
			];
			$output .= '<script type="application/json" class="ch-sum-data">'
				. json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
				. '</script>';
		} catch (\Throwable $e) {
			error_log('CHEESA Theme card data: ' . $e->getMessage());
		}
		return false;
	}

	/**
	 * Hook ArticleHandler::view — metadata untuk templates/frontend/pages/article.tpl.
	 * Bila gagal, template memakai tampilan bawaan OJS (article_details.tpl), jadi halaman tidak pernah rusak.
	 */
	public function prepareArticlePage($hookName, $args) {
		try {
			$request = $args[0];
			$article = $args[2] ?? null;
			$context = $request->getContext();
			if (!$article || !$context) return false;
			$tm = TemplateManager::getManager($request);
			$meta = CheesaThemeArticleMeta::build($request, $context, $article->getId());
			if (!$meta) return false;
			$citations = [];
			$parsed = $tm->getTemplateVars('parsedCitations');
			if ($parsed) {
				foreach ($parsed as $c) {
					$html = method_exists($c, 'getCitationWithLinks') ? $c->getCitationWithLinks() : (string) $c->getRawCitation();
					if (trim(strip_tags($html)) !== '') $citations[] = PKPString::stripUnsafeHtml($html);
				}
			}
			if (!$citations) {
				$pub = $args[3] ?? $article->getCurrentPublication();
				$raw = $pub ? (string) $pub->getData('citationsRaw') : '';
				foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) if (trim($line) !== '') $citations[] = htmlspecialchars(trim($line), ENT_QUOTES, 'UTF-8');
			}
			$tm->assign([
				'cfaLayout' => true,
				'ftM' => $meta,
				'ftMetaJson' => CheesaThemeArticleMeta::json($meta),
				'cfaCitations' => $citations,
			]);
		} catch (\Throwable $e) {
			error_log('CHEESA Theme article page: ' . $e->getMessage());
		}
		return false;
	}

	/** Hook Templates::Article::Main — data penulis & DOI untuk kepala halaman artikel. */
	public function addArticleData($hookName, $args) {
		$smarty = $args[1]; $output =& $args[2];
		if ($smarty->getTemplateVars('cfaLayout')) return false;   // tata letak baru sudah menampilkan semua ini
		try {
			$article = $smarty->getTemplateVars('article');
			$pub = $smarty->getTemplateVars('publication') ?: ($article ? $article->getCurrentPublication() : null);
			if (!$pub) return false;
			$authors = [];
			$primary = (int) $pub->getData('primaryContactId');
			$showMail = $this->getOption('chCorrEmail') !== 'mark';
			foreach ((array) $pub->getData('authors') as $a) {
				$cc = strtoupper((string) $a->getData('country'));
				$row = [
					'name' => $a->getFullName(),
					'aff' => trim((string) $a->getLocalizedData('affiliation')),
					'cc' => $cc,
					'country' => $cc ? $this->_countryName($cc) : '',
					'orcid' => (string) $a->getData('orcid'),
					'corr' => (int) $a->getId() === $primary,
				];
				if ($row['corr'] && $showMail && $a->getEmail()) $row['email'] = $a->getEmail();
				$authors[] = $row;
			}
			$m = $article ? $this->_metrics($article->getId()) : ['views' => 0, 'downloads' => 0];
			$data = ['authors' => $authors, 'doi' => (string) $pub->getStoredPubId('doi'), 'views' => $m['views'], 'downloads' => $m['downloads']];
			if ($article && $this->getOption('chArticleFacts') !== 'off') {
				$data['facts'] = $this->_facts($article, $pub, $smarty->getTemplateVars('issue'), $this->getOption('chArticleFacts') !== 'noeditor');
			}
			$output .= '<script type="application/json" id="ch-article-data">'
				. json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
				. '</script>';
		} catch (\Throwable $e) {
			error_log('CHEESA Theme article data: ' . $e->getMessage());
		}
		return false;
	}


	/** Tanggal proses naskah, editor yang menangani, hak cipta & lisensi (OJS 3.3). */
	private function _facts($article, $pub, $issue, $withEditors) {
		$fmt = function ($d) { return $d ? date('j M Y', strtotime($d)) : ''; };
		// Published = tanggal terbit artikel (metadata publikasi), bukan tanggal log/terbit ulang issue.
		// Available online = tanggal terbit versi pertama artikel (sama dengan Published bila hanya satu versi).
		$first = $pub->getData('datePublished');
		foreach ((array) $article->getData('publications') as $p) {
			$d = is_object($p) ? $p->getData('datePublished') : null;
			if ($d && (!$first || strtotime($d) < strtotime($first))) $first = $d;
		}
		$f = ['received' => $fmt($article->getDateSubmitted()), 'revised' => '', 'accepted' => '', 'online' => $fmt($first), 'published' => $fmt($pub->getData('datePublished'))];
		import('lib.pkp.classes.db.DAO');
		$dao = new DAO();
		$sid = (int) $article->getId();
		try {   // revisi terakhir yang diunggah penulis (file stage 15 = review revision)
			foreach ($dao->retrieve('SELECT MAX(created_at) AS d FROM submission_files WHERE submission_id = ? AND file_stage = ?', [$sid, 15]) as $r) { $r = (array) $r; $f['revised'] = $fmt($r['d']); }
		} catch (\Throwable $e) {}
		try {   // keputusan editor: Accept (1)
			foreach ($dao->retrieve('SELECT MAX(date_decided) AS d FROM edit_decisions WHERE submission_id = ? AND decision = ?', [$sid, 1]) as $r) { $r = (array) $r; $f['accepted'] = $fmt($r['d']); }
		} catch (\Throwable $e) {}
		$editors = [];
		if ($withEditors) {
			try {   // editor & section editor yang ditugaskan pada naskah (role 16 = manager/editor, 17 = section editor)
				$userDao = DAORegistry::getDAO('UserDAO');
				foreach ($dao->retrieve('SELECT DISTINCT sa.user_id FROM stage_assignments sa JOIN user_groups ug ON ug.user_group_id = sa.user_group_id WHERE sa.submission_id = ? AND ug.role_id IN (?, ?) AND sa.recommend_only = 0', [$sid, 16, 17]) as $r) {
					$r = (array) $r;
					$u = $userDao->getById((int) $r['user_id']);
					if ($u) $editors[] = $u->getFullName();
				}
			} catch (\Throwable $e) {}
		}
		$f['editors'] = array_values(array_unique($editors));
		$f['copyrightHolder'] = (string) $pub->getLocalizedData('copyrightHolder');
		$f['copyrightYear'] = (string) $pub->getData('copyrightYear');
		$f['licenseUrl'] = (string) $pub->getData('licenseUrl');
		return $f;
	}

	/** Berkas cache sederhana di folder cache OJS (JSON, dengan umur maksimal). */
	private function _cacheFile($key) {
		return rtrim(Core::getBaseDir(), '/') . '/cache/cheesaTheme-' . preg_replace('/[^a-z0-9_-]/i', '', $key) . '.json';
	}
	public function _cacheGet($key, $ttl) {
		$f = $this->_cacheFile($key);
		if (!is_file($f) || ($ttl && filemtime($f) < time() - $ttl)) return null;
		$d = json_decode((string) @file_get_contents($f), true);
		return is_array($d) ? $d : null;
	}
	public function _cachePut($key, $data) {
		$f = $this->_cacheFile($key);
		@file_put_contents($f . '.tmp', json_encode($data), LOCK_EX) && @rename($f . '.tmp', $f);
	}

	/**
	 * Views & Downloads untuk kartu artikel: SATU query untuk semua artikel di halaman issue
	 * (bukan satu query per artikel), lalu disimpan 30 menit di cache OJS.
	 */
	private function _issueMetrics($smarty, $submissionId) {
		static $map = null;
		$submissionId = (int) $submissionId;
		if ($map === null) {
			$map = [];
			$ids = [];
			$groups = $smarty->getTemplateVars('publishedSubmissions');
			if (is_array($groups)) foreach ($groups as $g) {
				foreach ((array) (is_array($g) && isset($g['articles']) ? $g['articles'] : []) as $a) if (is_object($a)) $ids[] = (int) $a->getId();
			}
			$ids = array_values(array_unique(array_filter($ids)));
			if (!$ids) $ids = [$submissionId];
			sort($ids);
			$key = 'metrics-' . md5(implode(',', $ids));
			$cached = $this->_cacheGet($key, 1800);
			if ($cached !== null) $map = $cached;
			else {
				foreach ($ids as $id) $map[$id] = ['views' => 0, 'downloads' => 0];
				try {
					import('lib.pkp.classes.db.DAO');
					$dao = new DAO();
					$in = implode(',', array_fill(0, count($ids), '?'));
					$rows = $dao->retrieve('SELECT submission_id, assoc_type, SUM(metric) AS n FROM metrics WHERE metric_type = ? AND assoc_type IN (?, ?) AND submission_id IN (' . $in . ') GROUP BY submission_id, assoc_type',
						array_merge(['ojs::counter', 1048585, 515], $ids));
					foreach ($rows as $r) {
						$r = (array) $r; $sid = (int) $r['submission_id'];
						if (!isset($map[$sid])) $map[$sid] = ['views' => 0, 'downloads' => 0];
						if ((int) $r['assoc_type'] === 1048585) $map[$sid]['views'] = (int) $r['n']; else $map[$sid]['downloads'] = (int) $r['n'];
					}
					$this->_cachePut($key, $map);
				} catch (\Throwable $e) {}
			}
		}
		if (!isset($map[$submissionId])) $map[$submissionId] = $this->_metrics($submissionId);   // artikel di luar daftar issue
		return $map[$submissionId] + ['views' => 0, 'downloads' => 0];
	}

	/** Statistik OJS 3.3 (tabel metrics): abstrak dilihat & berkas diunduh. */
	private function _metrics($submissionId) {
		$out = ['views' => 0, 'downloads' => 0];
		try {
			import('lib.pkp.classes.db.DAO');
			$dao = new DAO();
			foreach ($dao->retrieve('SELECT assoc_type, SUM(metric) AS n FROM metrics WHERE submission_id = ? AND metric_type = ? AND assoc_type IN (?, ?) GROUP BY assoc_type',
				[(int) $submissionId, 'ojs::counter', 1048585, 515]) as $r) {
				$r = (array) $r;
				if ((int) $r['assoc_type'] === 1048585) $out['views'] = (int) $r['n']; else $out['downloads'] = (int) $r['n'];
			}
		} catch (\Throwable $e) {}
		return $out;
	}

	private function _countryName($code) {
		static $countries = null, $names = null;
		if (isset(CheesaThemeBoard::SHORT[$code])) return CheesaThemeBoard::SHORT[$code];
		if ($names === null) $names = $this->_cacheGet('countries', 0) ?: [];   // nama negara disimpan permanen di cache
		if (isset($names[$code])) return $names[$code];
		$name = $code;
		try {
			if ($countries === null) { $f = new \Sokil\IsoCodes\IsoCodesFactory(); $countries = $f->getCountries(); }
			$c = $countries->getByAlpha2($code);
			if ($c) $name = $c->getLocalName();
		} catch (\Throwable $e) {}
		$names[$code] = $name; $this->_cachePut('countries', $names);
		return $name;
	}

	/** "halaman, halaman | blok, blok" per baris -> [[ [halaman...], [blok...] ], ...] */
	private function _rules($v) {
		$out = [];
		foreach (preg_split('/\r\n|\r|\n/', (string) $v) as $line) {
			if (strpos($line, '|') === false) continue;
			list($pages, $blocks) = array_map('trim', explode('|', $line, 2));
			$p = array_values(array_filter(array_map(function ($x) { return strtolower(trim($x, " /\t")); }, explode(',', $pages)), 'strlen'));
			$b = array_values(array_filter(array_map(function ($x) { return strtolower(trim($x)); }, explode(',', $blocks)), 'strlen'));
			if ($p && $b) $out[] = [$p, $b];
		}
		return $out;
	}

	/* ---------------- helper ---------------- */
	/* ---------- kontras warna (WCAG) ---------- */
	private function _rgb($hex) {
		$h = ltrim($hex, '#');
		if (strlen($h) === 3 || strlen($h) === 4) $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
	}
	private function _lum($hex) {
		$l = array_map(function ($c) { $c /= 255; return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4); }, $this->_rgb($hex));
		return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
	}
	private function _contrast($a, $b) {
		$x = $this->_lum($a); $y = $this->_lum($b);
		return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
	}
	/** Warna teks di atas latar $bg: gelap atau putih, mana yang lebih kontras. */
	private function _onColor($bg) {
		return $this->_contrast($bg, '#1a1300') >= $this->_contrast($bg, '#ffffff') ? '#1a1300' : '#ffffff';
	}
	/** Campur $c dengan putih sedikit demi sedikit sampai kontrasnya terhadap $bg >= $min (rona warna tetap). */
	private function _lighten($c, $bg, $min) {
		if ($this->_contrast($c, $bg) >= $min) return $c;
		list($r, $g, $b) = $this->_rgb($c);
		for ($t = 0.1; $t <= 1.0001; $t += 0.05) {
			$x = sprintf('#%02x%02x%02x', round($r + (255 - $r) * $t), round($g + (255 - $g) * $t), round($b + (255 - $b) * $t));
			if ($this->_contrast($x, $bg) >= $min) return $x;
		}
		return '#ffffff';
	}
	/** $c bila cukup terbaca di atas $bg (kontras >= 3), jika tidak amber CHEESA / putih. */
	private function _readable($c, $bg) {
		foreach ([$c, '#ed991f', '#ffd27a', '#ffffff'] as $x) if ($this->_contrast($x, $bg) >= 3) return $x;
		return '#ffffff';
	}

	/** "Teks|URL" + baris "- Sub|URL" -> [teks, url, [[sub, url], ...]] */
	private function _regMenu($v) {
		$main = null; $kids = [];
		foreach (preg_split('/\r\n|\r|\n/', (string) $v) as $line) {
			$line = trim($line);
			if ($line === '' || strpos($line, '|') === false) continue;
			$isKid = $line[0] === '-';
			list($t, $u) = array_map('trim', explode('|', ltrim($line, "- \t"), 2));
			if ($t === '' || !preg_match('#^(https?://|/)#i', $u)) continue;
			if ($isKid && $main) $kids[] = [$t, $u];
			elseif (!$isKid && !$main) $main = [$t, $u];
		}
		if (!$main) return null;
		if ($kids) $main[] = $kids;
		return $main;
	}

	/** "?v=<versi tema>" — URL CSS/JS berubah tiap update, jadi browser/server tidak memakai salinan lama. */
	private function _ver() {
		static $v = null;
		if ($v === null) {
			$x = @file_get_contents(__DIR__ . '/version.xml');
			$v = ($x && preg_match('#<release>\s*([0-9.]+)\s*</release>#', $x, $m)) ? '?v=' . $m[1] : '';
		}
		return $v;
	}

	private function _color($v, $fallback) {
		return (is_string($v) && preg_match('/^#[0-9a-f]{3,8}$/i', trim($v))) ? trim($v) : $fallback;
	}
	private function _list($v) {
		$out = [];
		foreach (explode(',', (string) $v) as $s) { $s = strtolower(trim($s)); if ($s !== '') $out[] = $s; }
		return $out;
	}
	private function _lines($v, $cols) {
		$out = [];
		foreach (preg_split('/\r\n|\r|\n/', (string) $v) as $line) {
			$line = trim($line);
			if ($line === '') continue;
			$p = array_map('trim', explode('|', $line));
			$out[] = array_pad(array_slice($p, 0, $cols), $cols, '');
		}
		return $out;
	}
}
