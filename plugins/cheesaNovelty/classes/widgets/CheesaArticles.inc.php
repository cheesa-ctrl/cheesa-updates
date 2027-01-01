<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/widgets/CheesaArticles.inc.php
 *
 * Daftar artikel untuk pembaca: halaman /rankings, widget Most Accessed, dan Editorial Pick di beranda.
 * Angkanya dari statistik penggunaan OJS (tabel metrics). Satu hitungan dipakai bersama dan disimpan di folder cache OJS.
 */

import('lib.pkp.classes.db.DAO');

class CheesaArticles {

	const BY = ['views' => 'Most read', 'downloads' => 'Most downloaded', 'total' => 'Views and downloads', 'rising' => 'Rising'];
	const PERIODS = ['all' => 'All time', '12' => 'Last 12 months', 'year' => 'This year', '30' => 'Last 30 days', 'month' => 'This month'];
	const LAYOUTS = ['table', 'podium', 'cards', 'bars', 'editorial'];
	const AT_VIEW = 1048585;   // ASSOC_TYPE_SUBMISSION
	const AT_FILE = 515;       // ASSOC_TYPE_SUBMISSION_FILE

	/** @var CheesaNoveltyThemePlugin */
	private $theme;
	private $cid;
	private static $memo = [];

	public function __construct($theme, $contextId) { $this->theme = $theme; $this->cid = (int) $contextId; }

	private static function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
	private function rows($sql, $p) { $out = []; foreach ((new DAO())->retrieve($sql, $p) as $r) $out[] = (array) $r; return $out; }

	/* ---------------- angka ---------------- */

	public static function forget($theme, $contextId) { $theme->_cachePut('articles-' . (int) $contextId, null); unset(self::$memo[(int) $contextId]); }

	/**
	 * id naskah => [section, tahun terbit, bahasa, V, D]; V (abstrak) dan D (berkas) = [semua, bulan ini, 30 hari, 30 hari sebelumnya, {tahun: n}, [12 bulan lengkap terakhir]]
	 * Bila sudah kedaluwarsa, pengunjung tetap mendapat data lama dan hitungan baru dibuat setelah halaman terkirim (bila server mendukung).
	 */
	public function data() {
		if (isset(self::$memo[$this->cid])) return self::$memo[$this->cid];
		$key = 'articles-' . $this->cid; $ttl = max(1, (int) $this->theme->widgets()->opt($this->cid, 'cacheHours')) * 3600;
		$c = $this->theme->_cacheGet($key, 0);
		if (!$c || empty($c['t'])) $c = $this->build($key);
		elseif (time() - $c['t'] > $ttl) {
			if (function_exists('fastcgi_finish_request')) register_shutdown_function(function () use ($key) { fastcgi_finish_request(); try { $this->build($key); } catch (\Throwable $e) { error_log('CHEESA Theme articles: ' . $e->getMessage()); } });
			else $c = $this->build($key);
		}
		return self::$memo[$this->cid] = $c;
	}

	private function build($key) {
		$rows = [];
		foreach ($this->rows('SELECT s.submission_id AS id, s.locale AS loc, p.section_id AS sec, p.date_published AS d FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id
			WHERE s.context_id = ? AND s.status = ?', [$this->cid, 3]) as $r) {
			$zero = [0, 0, 0, 0, [], array_fill(0, 12, 0)];
			$rows[(int) $r['id']] = [(int) $r['sec'], substr((string) $r['d'], 0, 4), (string) $r['loc'], $zero, $zero];
		}
		$cur = date('Ym'); $slot = [];
		for ($i = 12; $i >= 1; $i--) $slot[date('Ym', strtotime(date('Y-m-01') . ' -' . $i . ' months'))] = 12 - $i;
		foreach ($this->rows('SELECT submission_id AS id, assoc_type AS a, month AS m, SUM(metric) AS n FROM metrics
			WHERE context_id = ? AND metric_type = ? AND assoc_type IN (?, ?) AND submission_id IS NOT NULL GROUP BY submission_id, assoc_type, month', [$this->cid, 'ojs::counter', self::AT_VIEW, self::AT_FILE]) as $r) {
			if (!isset($rows[$r['id']])) continue;
			$x =& $rows[$r['id']][(int) $r['a'] === self::AT_VIEW ? 3 : 4]; $n = (int) $r['n']; $m = (string) $r['m']; $y = substr($m, 0, 4);
			$x[0] += $n; $x[4][$y] = ($x[4][$y] ?? 0) + $n;
			if ($m === $cur) $x[1] += $n;
			if (isset($slot[$m])) $x[5][$slot[$m]] += $n;
			unset($x);
		}
		$a = date('Ymd', strtotime('-30 days')); $b = date('Ymd', strtotime('-60 days'));
		foreach ($this->rows('SELECT submission_id AS id, assoc_type AS a, SUM(CASE WHEN day >= ? THEN metric ELSE 0 END) AS n, SUM(CASE WHEN day < ? THEN metric ELSE 0 END) AS p FROM metrics
			WHERE context_id = ? AND metric_type = ? AND assoc_type IN (?, ?) AND day >= ? GROUP BY submission_id, assoc_type', [$a, $a, $this->cid, 'ojs::counter', self::AT_VIEW, self::AT_FILE, $b]) as $r) {
			if (!isset($rows[$r['id']])) continue;
			$k = (int) $r['a'] === self::AT_VIEW ? 3 : 4; $rows[$r['id']][$k][2] = (int) $r['n']; $rows[$r['id']][$k][3] = (int) $r['p'];
		}
		$c = ['t' => time(), 'rows' => $rows];
		$this->theme->_cachePut($key, $c);
		return $c;
	}

	private static function pick($x, $period) {
		if ($period === 'all') return $x[0];
		if ($period === 'month') return $x[1];
		if ($period === '30') return $x[2];
		if ($period === '12') return $x[1] + array_sum($x[5]);
		return $x[4][$period === 'year' ? date('Y') : $period] ?? 0;
	}

	/** @return array id naskah => angka, terbesar dulu. $f = [sec, year, lang], kosong = semua */
	public function top($by, $period, $max, $f = ['', '', '']) {
		$out = [];
		foreach ($this->data()['rows'] as $id => $r) {
			if ($f[0] !== '' && (int) $f[0] !== (int) $r[0] || $f[1] !== '' && (string) $f[1] !== (string) $r[1] || $f[2] !== '' && $f[2] !== $r[2]) continue;
			if ($by === 'rising') $n = $r[3][2] + $r[4][2] - $r[3][3] - $r[4][3];
			else $n = ($by === 'downloads' ? 0 : self::pick($r[3], $period)) + ($by === 'views' ? 0 : self::pick($r[4], $period));
			if ($n > 0) $out[$id] = $n;
		}
		arsort($out);
		return array_slice($out, 0, $max, true);
	}

	/* ---------------- artikel ---------------- */

	/** Data satu kartu; null bila artikelnya tidak terbit di jurnal ini. */
	public function item($id, $request) {
		$s = Services::get('submission')->get((int) $id);
		if (!$s || (int) $s->getData('contextId') !== $this->cid || (int) $s->getData('status') !== 3 || !($p = $s->getCurrentPublication())) return null;
		$names = [];
		foreach ((array) $p->getData('authors') as $a) $names[] = $a->getFullName();
		static $issues = [], $sections = [];
		$iid = (int) $p->getData('issueId'); $sec = (int) $p->getData('sectionId');
		if ($iid && !isset($issues[$iid])) { $i = DAORegistry::getDAO('IssueDAO')->getById($iid, $this->cid); $issues[$iid] = $i ? $this->theme->widgets()->issueLabel($i) : ''; }
		if ($sec && !isset($sections[$sec])) { $x = DAORegistry::getDAO('SectionDAO')->getById($sec, $this->cid); $sections[$sec] = $x ? $x->getLocalizedTitle() : ''; }
		$d = $p->getData('datePublished'); $img = $p->getLocalizedData('coverImage');
		return ['title' => $p->getLocalizedFullTitle(), 'url' => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'article', 'view', $s->getBestId()),
			'authors' => count($names) > 3 ? $names[0] . ', ' . $names[1] . ' et al.' : implode(', ', $names), 'date' => $d ? date('F j, Y', strtotime($d)) : '',
			'issue' => $issues[$iid] ?? '', 'section' => $sections[$sec] ?? '',
			'img' => !empty($img['uploadName']) ? $p->getLocalizedCoverImageUrl($this->cid) : ''];
	}

	private static function thumb($a) {
		return '<a class="ch-ak-img" href="' . self::e($a['url']) . '" tabindex="-1" aria-hidden="true">' . ($a['img'] ? '<img src="' . self::e($a['img']) . '" alt="" loading="lazy">' : '<span class="fa fa-file-text-o"></span>') . '</a>';
	}

	/* ---------------- halaman /rankings ---------------- */

	/** Tab, periode, dan saringan yang sah; isian lain kembali ke bawaan. */
	private function query($request) {
		$t = $this->theme; $tabs = array_values(array_intersect(array_keys(self::BY), explode(',', $t->extra('chRankTabs')))) ?: ['views'];
		$g = function ($k) use ($request) { $v = $request->getUserVar($k); return is_string($v) ? $v : ''; };
		$first = in_array($t->extra('chRankBy'), $tabs, true) ? $t->extra('chRankBy') : $tabs[0];
		$years = $pub = $secs = $langs = [];
		foreach ($this->data()['rows'] as $r) {
			foreach ([3, 4] as $k) foreach ($r[$k][4] as $y => $n) $years[$y] = 1;
			if ($r[1] !== '') $pub[$r[1]] = $r[1];
			$secs[$r[0]] = 1; $langs[$r[2]] = 1;
		}
		krsort($years); krsort($pub);
		$periods = self::PERIODS; foreach (array_keys($years) as $y) if ((string) $y !== date('Y')) $periods[(string) $y] = (string) $y;
		$sec = [];
		foreach (array_keys($secs) as $id) { $x = DAORegistry::getDAO('SectionDAO')->getById($id, $this->cid); if ($x) $sec[$id] = $x->getLocalizedTitle(); }
		asort($sec); $names = AppLocale::getAllLocales(); $lang = [];
		foreach (array_keys($langs) as $l) $lang[$l] = preg_replace('/\s*\(.*$/', '', $names[$l] ?? $l);
		$filters = $t->extra('chRankFilters') === 'on' ? ['section' => ['Section', $sec], 'year' => ['Published in', $pub], 'lang' => ['Language', $lang]] : [];
		$f = [];
		foreach (['section', 'year', 'lang'] as $k) { $v = $g($k); $f[] = isset($filters[$k][1][$v]) ? $v : ''; }
		$by = in_array($g('by'), $tabs, true) ? $g('by') : $first; $def = $t->extra('chRankPeriod'); $per = $g('period');
		return ['tabs' => $tabs, 'by' => $by, 'first' => $first, 'period' => isset($periods[$per]) ? (string) $per : $def, 'def' => $def, 'periods' => $periods, 'filters' => $filters, 'f' => $f];
	}

	public function page($request) {
		$q = $this->query($request); $t = $this->theme; $layout = $t->extra('chRankLayout'); $prev = !empty($_GET['chpreview']);
		$link = function ($by) use ($q, $request, $prev) {
			return $request->url(null, 'rankings', null, null, array_filter(['by' => $by === $q['first'] ? '' : $by, 'period' => $q['period'] === $q['def'] ? '' : $q['period'], 'section' => $q['f'][0], 'year' => $q['f'][1], 'lang' => $q['f'][2], 'chpreview' => $prev ? '1' : ''], 'strlen'));
		};
		$h = '<div class="ch-ak" data-layout="' . self::e($layout) . '">';
		if (($intro = trim($t->extra('chRankIntro'))) !== '') $h .= '<p class="ch-ak-intro">' . nl2br(self::e($intro)) . '</p>';
		if (count($q['tabs']) > 1) {
			$h .= '<nav class="ch-ak-tabs" aria-label="Ranking">';
			foreach ($q['tabs'] as $b) $h .= '<a href="' . self::e($link($b)) . '"' . ($b === $q['by'] ? ' aria-current="page"' : '') . '>' . self::BY[$b] . '</a>';
			$h .= '</nav>';
		}
		$sel = function ($name, $label, $opts, $v, $any) {
			$o = $any ? '<option value="">All</option>' : '';
			foreach ($opts as $k => $x) $o .= '<option value="' . self::e($k) . '"' . ((string) $k === (string) $v ? ' selected' : '') . '>' . self::e($x) . '</option>';
			return '<label>' . $label . '<select name="' . $name . '">' . $o . '</select></label>';
		};
		$form = $q['by'] === 'rising' ? '' : $sel('period', 'Period', $q['periods'], $q['period'], false); $i = 0;
		foreach ($q['filters'] as $k => $x) { if (count($x[1]) > 1) $form .= $sel($k, $x[0], $x[1], $q['f'][$i], true); $i++; }
		if ($form !== '') $h .= '<form class="ch-ak-form" method="get" action="' . self::e($request->url(null, 'rankings')) . '">' . $form . '<input type="hidden" name="by" value="' . self::e($q['by']) . '">' . ($prev ? '<input type="hidden" name="chpreview" value="1">' : '') . '<button type="submit">Apply</button></form>';
		if ($q['by'] === 'rising') $h .= '<p class="ch-ak-note">Views and downloads of the last 30 days compared with the 30 days before.</p>';
		$unit = ['views' => ['view', 'views'], 'downloads' => ['download', 'downloads'], 'total' => ['in total', 'in total'], 'rising' => ['more', 'more']][$q['by']];
		$list = ''; $n = 0; $rows = $this->data()['rows'];
		$top = $this->top($q['by'], $q['period'], (int) $t->extra('chRankCount'), $q['f']); $max = $top ? max($top) : 1;
		foreach ($top as $id => $v) {
			if (!$a = $this->item($id, $request)) continue;
			$n++; $r = $rows[$id];
			$tr = []; foreach ($r[3][5] as $k => $x) $tr[] = ($q['by'] === 'downloads' ? 0 : $x) + ($q['by'] === 'views' ? 0 : $r[4][5][$k]);
			$meta = implode('', array_map(function ($x) { return '<span>' . self::e($x) . '</span>'; }, array_filter([$a['issue'], $a['section'], $a['date']], 'strlen')));
			$list .= '<li style="--w:' . round(max(2, $v / $max * 100), 1) . '%"><span class="ch-ak-n">' . $n . '</span>' . self::thumb($a)
				. '<div class="ch-ak-b"><h2><a href="' . self::e($a['url']) . '">' . self::e($a['title']) . '</a></h2><p class="ch-ak-au">' . self::e($a['authors']) . '</p><p class="ch-ak-me">' . $meta . '</p></div>'
				. self::spark($tr) . '<div class="ch-ak-v"><b>' . ($q['by'] === 'rising' ? '+' : '') . number_format($v) . '</b><small>' . $unit[$v === 1 ? 0 : 1] . '</small></div><i class="ch-ak-bar" aria-hidden="true"></i></li>';
		}
		$h .= $list !== '' ? '<ol class="ch-ak-list is-' . self::e($layout) . '">' . $list . '</ol>' : '<p class="ch-ak-none">There are no numbers for this choice yet. Try another period.</p>';
		return $h . '<p class="ch-ak-note">Counts are abstract views and file downloads recorded by this site, not unique readers. Updated ' . date('F j, Y, H:i', $this->data()['t']) . '.</p></div>';
	}

	/** Garis 12 bulan lengkap terakhir. */
	private static function spark($v) {
		$m = max($v); if (!$m) return '<span class="ch-ak-sp"></span>';
		$p = []; foreach (array_values($v) as $i => $x) $p[] = round($i * 100 / 11, 1) . ',' . round(28 - $x / $m * 24, 1);
		return '<svg class="ch-ak-sp" viewBox="0 0 100 32" preserveAspectRatio="none" role="img" aria-label="Last 12 months"><polyline points="' . implode(' ', $p) . '" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>';
	}

	/* ---------------- Editorial Pick ---------------- */

	public function picks($request) {
		$t = $this->theme; $n = max(1, min(20, (int) $t->extra('chPickCount'))); $src = $t->extra('chPickFrom');
		if ($src === 'read') $ids = array_keys($this->top('total', '12', $n));
		elseif ($src === 'latest') $ids = array_column($this->rows('SELECT s.submission_id AS id FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.context_id = ? AND s.status = ? ORDER BY p.date_published DESC, s.submission_id DESC LIMIT ' . $n, [$this->cid, 3]), 'id');
		else $ids = array_filter(explode(',', $t->extra('chPicks')));
		$h = '';
		foreach ($ids as $id) {
			if (!$a = $this->item($id, $request)) continue;
			$li = function ($ico, $x) { return $x === '' ? '' : '<p><span class="fa fa-' . $ico . '" aria-hidden="true"></span>' . self::e($x) . '</p>'; };
			$h .= '<article>' . self::thumb($a) . '<div><h3><a href="' . self::e($a['url']) . '">' . self::e($a['title']) . '</a></h3>' . $li('calendar', $a['date']) . $li('user', $a['authors']) . $li('book', $a['issue']) . '</div></article>';
		}
		if ($h === '') return '';
		$grid = $t->extra('chPickView') === 'grid';
		return '<section class="ch-pick' . ($grid ? ' is-grid' : '') . '"><div class="ch-pick-h"><h2>' . self::e($t->extra('chPickTitle') ?: 'Editorial Pick') . '</h2></div><div class="ch-pick-l"' . ($grid ? '' : ' tabindex="0" role="group" aria-label="' . self::e($t->extra('chPickTitle')) . '"') . '>' . $h . '</div></section>';
	}

	/** Pencarian artikel untuk dashboard: [id, judul, keterangan]. $ids = ambil artikel tertentu menurut urutannya. */
	public function find($request, $q, $ids = null) {
		if ($ids === null) {
			$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($q))) . '%';
			$ids = array_column($this->rows('SELECT s.submission_id AS id, p.date_published FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.context_id = ? AND s.status = ?
				AND (EXISTS (SELECT 1 FROM publication_settings ps WHERE ps.publication_id = p.publication_id AND ps.setting_name = ? AND LOWER(ps.setting_value) LIKE ?)
				OR EXISTS (SELECT 1 FROM authors a JOIN author_settings x ON x.author_id = a.author_id WHERE a.publication_id = p.publication_id AND x.setting_name IN (?, ?) AND LOWER(x.setting_value) LIKE ?))
				ORDER BY p.date_published DESC, s.submission_id DESC LIMIT 12', [$this->cid, 3, 'title', $like, 'givenName', 'familyName', $like]), 'id');
		}
		$out = [];
		foreach ($ids as $id) if ($a = $this->item($id, $request)) $out[] = [(int) $id, $a['title'], implode(' · ', array_filter([$a['authors'], $a['issue']], 'strlen')), $a['img']];
		return $out;
	}
}
