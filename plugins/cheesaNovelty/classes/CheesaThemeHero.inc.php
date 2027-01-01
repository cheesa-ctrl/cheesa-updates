<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/CheesaThemeHero.inc.php
 *
 * The journal description banner (formerly the Journal Hero plugin). Colours and font follow the theme.
 */
class CheesaThemeHero {

	/** Default values for every setting. */
	const DEFAULTS = [
		'style' => 'carousel',          // carousel | profile
		'pages' => 'home',              // home | all
		'extraPages' => '',             // extra page names when pages = home, e.g. "countrystats, about"
		'position' => 'afterHeader',    // beforeHeader | beforeMenu | afterHeader | beforeContent
		'hideSiteName' => false,
		'hideSelectors' => '.ch-issn > a',
		'layout' => 'boxed',            // boxed | full
		'boxWidth' => 0,                // px, 0 = match the site's content width
		'size' => 'compact',            // compact | normal
		'heroTitle' => '',
		'eyebrow' => '',
		'heroDescription' => '',
		'descriptionLength' => 210,
		'backgroundUrl' => '',
		'useHomepageImage' => true,
		'rankLabel' => '',
		'rankValue' => '',
		'rankUrl' => '',
		'printIssnUrl' => '',
		'onlineIssnUrl' => '',
		'showIssn' => true,
		'showFeatures' => true,
		'media' => 'carousel',          // carousel | current | logo | image | none
		'mediaUrl' => '',
		'mediaLink' => '',
		'coverCount' => 6,
		'showStrip' => true,
		'subtitle' => '',
		'stats' => '',
		'doiPrefix' => '',
		'license' => '',
		'frequency' => '',
		'showSubmit' => true,
		'colorTitle' => '#FFFFFF',
		'colorRank' => '#2563EB',
	];

	/** Ensure the hero is injected once per page. */
	private $_injected = false;

	/** Same place as the former Journal Hero plugin, so its settings are used as they are. */
	const STORE = 'journalheroplugin';

	/** @var CheesaNoveltyThemePlugin */
	private $theme;

	public function __construct($theme) { $this->theme = $theme; }

	public static function saved($contextId, $name) {
		$v = DAORegistry::getDAO('PluginSettingsDAO')->getSetting((int) $contextId, self::STORE, $name);
		return $v === null ? self::DEFAULTS[$name] : $v;
	}

	public static function save($contextId, $name, $v) {
		DAORegistry::getDAO('PluginSettingsDAO')->updateSetting((int) $contextId, self::STORE, $name, $v, is_bool($v) ? 'bool' : (is_int($v) ? 'int' : 'string'));
	}

	/** Setting with its default; the unsaved value during a preview. */
	public function getHeroSetting($contextId, $name) {
		$d = $this->theme->draftValue('hero.' . $name);
		return $d === null ? self::saved($contextId, $name) : $d;
	}

	const TEXT = [
		'en_US' => [
			'authorGuidelines' => 'Author Guidelines',
			'contact' => 'Contact',
			'feature.digital' => 'Digital Platform',
			'feature.digital.desc' => 'Easy to access anywhere',
			'feature.oa' => 'Open Access',
			'feature.oa.desc' => 'Free access for everyone',
			'feature.peer' => 'Peer Reviewed',
			'feature.peer.desc' => 'Reviewed by experts in the field',
			'next' => 'Next',
			'prev' => 'Previous',
			'rank' => 'Rank',
			'strip.editors' => 'Editorial Team',
			'strip.editors.desc' => 'Managed by a professional editorial board',
			'strip.ojs' => 'Open Journal Systems',
			'strip.ojs.desc' => 'A reliable electronic journal management platform',
			'strip.quality' => 'Quality & Integrity',
			'strip.quality.desc' => 'Upholding high standards of publication ethics',
			'submit' => 'Submit an article',
			'submit.desc' => 'Send your manuscript through the online system.',
			'tile.accreditation' => 'Accreditation',
			'tile.doiPrefix' => 'DOI prefix',
			'tile.frequency' => 'Frequency',
			'tile.license' => 'License',
			'tile.onlineIssn' => 'Online ISSN',
			'tile.printIssn' => 'Print ISSN',
		],
		'id_ID' => [
			'authorGuidelines' => 'Pedoman Penulis',
			'contact' => 'Kontak',
			'feature.digital' => 'Platform Digital',
			'feature.digital.desc' => 'Mudah diakses di mana pun',
			'feature.oa' => 'Open Access',
			'feature.oa.desc' => 'Akses terbuka untuk semua',
			'feature.peer' => 'Peer Reviewed',
			'feature.peer.desc' => 'Ditelaah oleh pakar di bidangnya',
			'next' => 'Berikutnya',
			'prev' => 'Sebelumnya',
			'rank' => 'Peringkat',
			'strip.editors' => 'Dewan Redaksi',
			'strip.editors.desc' => 'Dikelola oleh dewan redaksi profesional',
			'strip.ojs' => 'Open Journal Systems',
			'strip.ojs.desc' => 'Platform manajemen jurnal elektronik yang andal',
			'strip.quality' => 'Kualitas & Integritas',
			'strip.quality.desc' => 'Menjunjung tinggi etika publikasi ilmiah',
			'submit' => 'Kirim Naskah',
			'submit.desc' => 'Kirim naskah Anda melalui sistem daring.',
			'tile.accreditation' => 'Akreditasi',
			'tile.doiPrefix' => 'Prefix DOI',
			'tile.frequency' => 'Frekuensi',
			'tile.license' => 'Lisensi',
			'tile.onlineIssn' => 'Online ISSN',
			'tile.printIssn' => 'Print ISSN',
		],
	];
	private function text() {
		$l = AppLocale::getLocale();
		return self::TEXT[isset(self::TEXT[$l]) ? $l : (strncmp($l, 'id', 2) ? 'en_US' : 'id_ID')];
	}

	/**
	 * Prepare the hero and register an output filter that inserts it.
	 */
	public function handleDisplay($hookName, $args) {
		if ($this->theme->extra('chHero') !== 'on') return false;
		$templateMgr = $args[0];
		$template = $args[1];

		$template = (string) $template;
		// Public pages only: OJS frontend pages, or pages rendered by other plugins
		// (their template names look like "plugins-...:templates/x.tpl").
		// Back-office templates (dashboard/, management/, ...) are skipped.
		if (strpos($template, 'frontend/pages/') !== 0 && strpos($template, ':') === false) return false;

		$request = Application::get()->getRequest();
		$context = $request->getContext();
		if (!$context) return false;
		$contextId = $context->getId();

		if ($this->getHeroSetting($contextId, 'pages') === 'home' && $template !== 'frontend/pages/indexJournal.tpl') {
			// Extra pages by their URL name: /index.php/{journal}/{page}/...
			$extra = array_filter(array_map(function ($p) { return strtolower(trim($p, " \t/")); },
				preg_split('/[\s,]+/', (string) $this->getHeroSetting($contextId, 'extraPages'))), 'strlen');
			$page = strtolower((string) $request->getRequestedPage());
			$op = strtolower((string) $request->getRequestedOp());
			if (!$extra || (!in_array($page, $extra, true) && !in_array($page . '/' . $op, $extra, true))) {
				return false;
			}
		}

		// The profile style sets its title in a serif font, unless another site font was chosen
		if ($this->getHeroSetting($contextId, 'style') === 'profile' && $this->siteFont() === 'inter') {
			$templateMgr->addStyleSheet('cheesaHeroFont', 'https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,600;0,8..60,700;1,8..60,500&display=swap', ['contexts' => 'frontend']);
		}
		$templateMgr->addStyleSheet('cheesaHero', $this->theme->assetUrl($request, 'styles/hero.css'), ['contexts' => 'frontend']);
		$rank = (string) $this->getHeroSetting($contextId, 'colorRank');
		if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $rank)) $rank = self::DEFAULTS['colorRank'];
		$title = (string) $this->getHeroSetting($contextId, 'colorTitle');
		if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $title)) $title = self::DEFAULTS['colorTitle'];
		$templateMgr->addStyleSheet('cheesaHeroVars', '.jh-root{--jh-title:' . $title . ';--jh-primary:var(--nv-navy);--jh-accent:var(--nv-hl);--jh-rank:' . $rank . ';}', ['contexts' => 'frontend', 'inline' => true]);
		if ($this->getHeroSetting($contextId, 'hideSiteName')) {
			// Join the banner to the top of the page: hide the site name/logo,
			// extra header elements (e.g. the theme's ISSN bar) and the header's top padding.
			$selectors = ['.pkp_structure_head .pkp_site_name'];
			$extra = trim((string) $this->getHeroSetting($contextId, 'hideSelectors'));
			// v1.3.x default hid the whole ISSN bar, which on small screens also holds the user menu
			if ($extra === '.ch-issn') $extra = '.ch-issn > a';
			foreach (preg_split('/[\r\n,]+/', $extra) as $sel) {
				$sel = trim($sel);
				if ($sel !== '' && preg_match('/^[a-zA-Z0-9_\-\.#\s>:\[\]="\'*]+$/', $sel)) $selectors[] = $sel;
			}
			// Prefix with "html:root body" so theme rules such as ":root body .x{display:flex!important}" cannot win
			$selectors = array_map(function ($sel) {
				return preg_match('/^(html|body|:root)\b/i', $sel) ? $sel : 'html:root body ' . $sel;
			}, $selectors);
			$css = implode(',', $selectors) . '{display:none!important}'
				. 'html:root body .pkp_structure_head .pkp_head_wrapper{padding-top:0!important}'
				. 'html:root body .pkp_structure_head .pkp_site_name_wrapper{min-height:0!important;padding-top:0!important;padding-bottom:0!important}';
			$templateMgr->addStyleSheet('cheesaHeroHideName', $css, ['contexts' => 'frontend', 'inline' => true]);
		}
		$templateMgr->addJavaScript('cheesaHero', $this->theme->assetUrl($request, 'js/hero.js'), ['contexts' => 'frontend']);

		$templateMgr->assign('jh', $this->_buildData($request, $context));
		$html = $templateMgr->fetch($this->theme->getTemplateResource('hero.tpl'));

		$position = $this->getHeroSetting($contextId, 'position');
		$plugin = $this;
		$templateMgr->registerFilter('output', function ($output, $smarty) use ($plugin, $html, $position) {
			return $plugin->injectHero($output, $html, $position);
		});

		return false;
	}

	/**
	 * Insert the hero HTML into the full page output.
	 */
	public function injectHero($output, $html, $position) {
		if ($this->_injected || strpos($output, '<body') === false) return $output;
		// Only on public pages that use the OJS frontend header (never the back office)
		if (strpos($output, 'pkp_structure_head') === false) return $output;

		$patterns = [
			// Before the whole site header
			'beforeHeader' => ['/<header[^>]*class="[^"]*\bpkp_structure_head\b[^"]*"[^>]*>/i', '/<header\b[^>]*>/i'],
			// Inside the header, just before the main menu
			'beforeMenu' => ['/<nav[^>]*class="[^"]*\bpkp_site_nav_menu\b[^"]*"[^>]*>/i', '/<div[^>]*class="[^"]*\bpkp_navigation_primary_row\b[^"]*"[^>]*>/i'],
			// Before the main content area
			'beforeContent' => ['/<div[^>]*class="[^"]*\bpkp_structure_content\b[^"]*"[^>]*>/i'],
		];

		if (isset($patterns[$position])) {
			foreach ($patterns[$position] as $pattern) {
				if (preg_match($pattern, $output, $m, PREG_OFFSET_CAPTURE)) {
					$this->_injected = true;
					return substr_replace($output, $html, $m[0][1], 0);
				}
			}
		}

		// Default / fallback: right after the first closing </header>
		$pos = stripos($output, '</header>');
		if ($pos !== false) {
			$this->_injected = true;
			return substr_replace($output, $html, $pos + strlen('</header>'), 0);
		}
		if (preg_match($patterns['beforeContent'][0], $output, $m, PREG_OFFSET_CAPTURE)) {
			$this->_injected = true;
			return substr_replace($output, $html, $m[0][1], 0);
		}
		return $output;
	}

	private function siteFont() { return $this->theme->extra('chFont') ?: 'inter'; }

	/**
	 * Collect everything the hero template needs.
	 */
	private function _buildData($request, $context) {
		$contextId = $context->getId();
		$s = function ($name) use ($contextId) { return $this->getHeroSetting($contextId, $name); };

		// Title & description
		$title = trim((string) $s('heroTitle'));
		if ($title === '') $title = $context->getLocalizedName();

		$description = trim((string) $s('heroDescription'));
		if ($description === '') {
			$description = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $context->getLocalizedData('description')), ENT_QUOTES, 'UTF-8')));
			$max = max(0, (int) $s('descriptionLength'));
			if ($max && mb_strlen($description) > $max) {
				$description = rtrim(mb_substr($description, 0, $max)) . '…';
			}
		}

		// Background image
		$background = trim((string) $s('backgroundUrl'));
		if ($background === '' && $s('useHomepageImage')) {
			$image = $context->getLocalizedData('homepageImage');
			if (is_array($image) && !empty($image['uploadName'])) {
				import('classes.file.PublicFileManager');
				$publicFileManager = new PublicFileManager();
				$background = $request->getBaseUrl() . '/' . $publicFileManager->getContextFilesPath($contextId) . '/' . rawurlencode($image['uploadName']);
			}
		}

		// Recent issues for the cover carousel
		$covers = [];
		$media = $s('media');
		if (!in_array($media, ['carousel', 'current', 'logo', 'image', 'none'])) $media = 'carousel';

		if ($media === 'carousel') {
			$count = max(1, min(12, (int) $s('coverCount')));
			try {
				$issueDao = DAORegistry::getDAO('IssueDAO');
				import('lib.pkp.classes.db.DBResultRange');
				$issues = $issueDao->getPublishedIssues($contextId, new DBResultRange($count, 1))->toArray();
				$dispatcher = $request->getDispatcher();
				foreach ($issues as $issue) {
					$covers[] = [
						'url' => $dispatcher->url($request, ROUTE_PAGE, null, 'issue', 'view', $issue->getBestIssueId()),
						'image' => $issue->getLocalizedCoverImageUrl(),
						'alt' => $issue->getLocalizedCoverImageAltText(),
						'title' => $issue->getLocalizedTitle() ?: ($context->getLocalizedAcronym() ?: $context->getLocalizedName()),
						'label' => $issue->getIssueIdentification(['showTitle' => false]),
					];
				}
			} catch (Exception $e) {
				$covers = [];
			}
		}

		// Links: Sinta (optional), ISSN (custom URL or the ISSN Portal by default)
		$cleanUrl = function ($url) {
			$url = trim((string) $url);
			return preg_match('#^https?://#i', $url) ? $url : '';
		};
		$issnUrl = function ($custom, $issn) use ($cleanUrl) {
			$custom = $cleanUrl($custom);
			if ($custom !== '') return $custom;
			return $issn ? 'https://portal.issn.org/resource/ISSN/' . rawurlencode($issn) : '';
		};
		$printIssn = $s('showIssn') ? (string) $context->getData('printIssn') : '';
		$onlineIssn = $s('showIssn') ? (string) $context->getData('onlineIssn') : '';

		$dispatcher = $request->getDispatcher();
		$profile = ($s('style') === 'profile') ? $this->_buildProfileData($request, $context, $s) : null;

		return [
			'style' => $profile ? 'profile' : 'carousel',
			'profile' => $profile,
			'font' => $this->siteFont() === 'inter' ? 'inter' : 'theme',
			't' => $this->text(),
			'layout' => $s('layout') === 'full' ? 'full' : 'boxed',
			'size' => $s('size') === 'normal' ? 'normal' : 'compact',
			'boxWidth' => max(0, (int) $s('boxWidth')),
			'title' => $title,
			'eyebrow' => trim((string) $s('eyebrow')),
			'description' => $description,
			'background' => $background,
			'rankLabel' => trim((string) $s('rankLabel')) ?: $this->text()['rank'],
			'rankValue' => trim((string) $s('rankValue')),
			'rankUrl' => $cleanUrl($s('rankUrl')),
			'printIssn' => $printIssn,
			'onlineIssn' => $onlineIssn,
			'printIssnUrl' => $issnUrl($s('printIssnUrl'), $printIssn),
			'onlineIssnUrl' => $issnUrl($s('onlineIssnUrl'), $onlineIssn),
			'showFeatures' => (bool) $s('showFeatures'),
			'covers' => $covers,
			'media' => $media,
			'single' => $this->_singleMedia($request, $context, $media, $s),
			'showStrip' => (bool) $s('showStrip'),
			'journalName' => $context->getLocalizedAcronym() ?: $context->getLocalizedName(),
			'editorialUrl' => $this->theme->boardUrl($request),
			'aboutUrl' => $dispatcher->url($request, ROUTE_PAGE, null, 'about'),
		];
	}

	/**
	 * One image for the right-hand side: current issue cover, the journal logo,
	 * or any image URL.
	 */
	private function _singleMedia($request, $context, $media, $s) {
		if (!in_array($media, ['current', 'logo', 'image'])) return null;
		$contextId = $context->getId();
		$dispatcher = $request->getDispatcher();
		$cleanUrl = function ($url) {
			$url = trim((string) $url);
			return preg_match('#^https?://#i', $url) ? $url : '';
		};
		$link = $cleanUrl($s('mediaLink'));

		if ($media === 'current') {
			try {
				$issue = DAORegistry::getDAO('IssueDAO')->getCurrent($contextId);
			} catch (Exception $e) {
				$issue = null;
			}
			if (!$issue) return null;
			return [
				'kind' => 'cover',
				'image' => $issue->getLocalizedCoverImageUrl(),
				'alt' => $issue->getLocalizedCoverImageAltText() ?: $issue->getIssueIdentification(),
				'title' => $issue->getLocalizedTitle() ?: ($context->getLocalizedAcronym() ?: $context->getLocalizedName()),
				'label' => $issue->getIssueIdentification(['showTitle' => false]),
				'url' => $link ?: $dispatcher->url($request, ROUTE_PAGE, null, 'issue', 'view', $issue->getBestIssueId()),
			];
		}

		$image = '';
		$alt = $context->getLocalizedName();
		if ($media === 'image') {
			$image = $cleanUrl($s('mediaUrl'));
		}
		if ($image === '') {
			// Journal logo (Website > Appearance > Logo), then thumbnail
			foreach (['pageHeaderLogoImage', 'journalThumbnail'] as $field) {
				$logo = $context->getLocalizedData($field);
				if (is_array($logo) && !empty($logo['uploadName'])) {
					import('classes.file.PublicFileManager');
					$publicFileManager = new PublicFileManager();
					$image = $request->getBaseUrl() . '/' . $publicFileManager->getContextFilesPath($contextId) . '/' . rawurlencode($logo['uploadName']);
					if (!empty($logo['altText'])) $alt = $logo['altText'];
					break;
				}
			}
		}
		if ($image === '') return null;
		return ['kind' => 'logo', 'image' => $image, 'alt' => $alt, 'url' => $link];
	}

	/**
	 * Extra data for the "profile" style: current-issue cover, info tiles,
	 * statistics and submission links.
	 */
	private function _buildProfileData($request, $context, $s) {
		$contextId = $context->getId();
		$dispatcher = $request->getDispatcher();

		// Current issue cover
		$cover = null;
		try {
			$issue = DAORegistry::getDAO('IssueDAO')->getCurrent($contextId);
			if ($issue) {
				$cover = [
					'url' => $dispatcher->url($request, ROUTE_PAGE, null, 'issue', 'view', $issue->getBestIssueId()),
					'image' => $issue->getLocalizedCoverImageUrl(),
					'alt' => $issue->getLocalizedCoverImageAltText(),
					'label' => $issue->getIssueIdentification(['showTitle' => false]),
					'year' => $issue->getYear(),
				];
			}
		} catch (Exception $e) {
			$cover = null;
		}

		// Info tiles
		$tiles = [];
		$rank = trim((string) $s('rankValue'));
		if ($rank !== '') {
			$badge = preg_match('/sinta\s*(\d)/i', $rank, $m) ? 'S' . $m[1] : mb_strtoupper(mb_substr(preg_replace('/\s+/', '', $rank), 0, 2));
			$tiles[] = ['badge' => $badge, 'label' => $this->text()['tile.accreditation'], 'value' => $rank, 'url' => preg_match('#^https?://#i', (string) $s('rankUrl')) ? $s('rankUrl') : ''];
		}
		if ($s('showIssn')) {
			foreach (['printIssn' => 'tile.printIssn', 'onlineIssn' => 'tile.onlineIssn'] as $field => $key) {
				$issn = (string) $context->getData($field);
				if ($issn === '') continue;
				$custom = (string) $s($field . 'Url');
				$tiles[] = ['badge' => 'ISSN', 'label' => $this->text()[$key], 'value' => $issn,
					'url' => preg_match('#^https?://#i', $custom) ? $custom : 'https://portal.issn.org/resource/ISSN/' . rawurlencode($issn)];
			}
		}
		$doiPrefix = trim((string) $s('doiPrefix'));
		if ($doiPrefix === '') {
			$doiPlugin = PluginRegistry::getPlugin('pubIds', 'doipubidplugin');
			if ($doiPlugin && $doiPlugin->getSetting($contextId, 'enabled')) {
				$doiPrefix = (string) $doiPlugin->getSetting($contextId, 'doiPrefix');
			}
		}
		if ($doiPrefix !== '') {
			$tiles[] = ['badge' => 'DOI', 'label' => $this->text()['tile.doiPrefix'], 'value' => $doiPrefix, 'url' => ''];
		}
		$license = trim((string) $s('license'));
		$licenseUrl = (string) $context->getData('licenseUrl');
		if ($license === '' && preg_match('#creativecommons\.org/licenses/([a-z\-]+)/#i', $licenseUrl, $m)) {
			$license = 'CC ' . strtoupper($m[1]);
		}
		if ($license !== '') {
			$tiles[] = ['badge' => 'CC', 'label' => $this->text()['tile.license'], 'value' => $license, 'url' => $licenseUrl];
		}
		$frequency = trim((string) $s('frequency'));
		if ($frequency !== '') {
			$badge = preg_match('/(\d+)/', $frequency, $m) ? $m[1] . '×' : '↻';
			$tiles[] = ['badge' => $badge, 'label' => $this->text()['tile.frequency'], 'value' => $frequency, 'url' => ''];
		}

		// Statistics: one "value | label" per line
		$stats = [];
		foreach (preg_split('/\r\n|\r|\n/', (string) $s('stats')) as $line) {
			$parts = array_map('trim', explode('|', $line, 2));
			if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
				$stats[] = ['value' => $parts[0], 'label' => $parts[1]];
			}
			if (count($stats) >= 4) break;
		}

		return [
			'subtitle' => trim((string) $s('subtitle')),
			'cover' => $cover,
			'tiles' => $tiles,
			'stats' => $stats,
			'showSubmit' => (bool) $s('showSubmit'),
			'submitUrl' => $dispatcher->url($request, ROUTE_PAGE, null, 'about', 'submissions'),
			'contactUrl' => $dispatcher->url($request, ROUTE_PAGE, null, 'about', 'contact'),
		];
	}

}
