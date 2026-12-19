<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/CheesaThemeArticleMeta.inc.php
 * Metadata artikel OJS 3.3 untuk tampilan teks lengkap ala PLOS (penulis, afiliasi, tanggal, lisensi, statistik, sitasi).
 */

use Illuminate\Database\Capsule\Manager as Capsule;

class CheesaThemeArticleMeta {

	/* ------------------------------------------------------------------ metadata artikel (tampilan ala PLOS) */

	public static function build($request, $context, $sid) {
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
					'country' => strtolower((string) $a->getData('country')),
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
			$m['archiveUrl'] = $request->url(null, 'issue', 'archive');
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
			$m['licenseUrl'] = $lic; $m['licenseName'] = self::licenseName($lic);
			$m['licenseBadge'] = preg_match('#creativecommons\.org/licenses/([a-z\-]+)/([\d.]+)#i', $lic, $lm) ? 'https://licensebuttons.net/l/' . strtolower($lm[1]) . '/' . $lm[2] . '/88x31.png' : '';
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

			// graphical abstract = cover image artikel
			$m['cover'] = ''; $m['coverAlt'] = '';
			try {
				$cv = $L($pub->getData('coverImage'));
				if (is_array($cv) && !empty($cv['uploadName'])) {
					import('classes.file.PublicFileManager');
					$pfm = new PublicFileManager();
					$m['cover'] = $request->getBaseUrl() . '/' . $pfm->getContextFilesPath((int) $context->getId()) . '/' . $cv['uploadName'];
					$m['coverAlt'] = (string) ($cv['altText'] ?? '');
				}
			} catch (\Throwable $e) {}
			$m['citation'] = self::citationText($m);
			return $m;
		} catch (\Throwable $e) {
			error_log('cheesaFullText meta: ' . $e->getMessage());
			return null;
		}
	}

	/** Data ringkas untuk JavaScript (sitasi RIS/BibTeX, bagikan) */
	public static function json($m) {
		return json_encode($m ? [
			'title' => $m['title'], 'authors' => array_map(function ($a) { return ['given' => $a['given'], 'family' => $a['family']]; }, $m['authors']),
			'journal' => $m['journal'], 'abbr' => $m['abbr'], 'issn' => $m['issn'], 'volume' => $m['volume'], 'number' => $m['number'],
			'year' => $m['year'], 'pages' => $m['pages'], 'doi' => $m['doi'], 'url' => $m['articleUrl'], 'published' => $m['published'],
			'keywords' => $m['keywords'], 'abstract' => trim(html_entity_decode(strip_tags($m['abstract']), ENT_QUOTES, 'UTF-8')), 'citation' => $m['citation'],
			'publisher' => $m['publisher'],
		] : null, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
	}

	/** Gaya sitasi ringkas (seperti PLOS): Agustriyanto R, Setyopratomo P (2026) Judul. CHEESA 9(2): 83–94. https://doi.org/... */
	public static function citationText(array $m) {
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

	public static function licenseName($url) {
		if (!preg_match('#creativecommons\.org/licenses/([a-z\-]+)/([\d.]+)#i', (string) $url, $mm)) return $url !== '' ? 'License' : '';
		return 'CC ' . strtoupper($mm[1]) . ' ' . $mm[2];
	}

	/**
	 * Buang bagian awal naskah (judul, penulis, afiliasi, tabel korespondensi, kata kunci) yang ada sebelum bab pertama,
	 * serta bab "Abstract" bila abstrak OJS sudah ditampilkan.
	 */
	public static function stripFrontMatter(array $r, $hasAbstract) {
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

}
