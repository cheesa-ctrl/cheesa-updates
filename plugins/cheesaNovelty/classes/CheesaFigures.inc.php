<?php
/**
 * Kotak angka jurnal di beranda (Rejection Rate, Days to Accept, dan seterusnya).
 * Angkanya dibaca dari layanan yang sama dengan Statistics > Editorial Activity di OJS,
 * jadi selalu sama dengan halaman itu. Kotak lain (misalnya akreditasi) diisi sendiri di dashboard.
 */
class CheesaFigures {

	/** kunci OJS => tulisan di kotak; urutannya = urutan di beranda */
	const KEYS = [
		'declineRate' => 'Rejection Rate', 'acceptanceRate' => 'Acceptance Rate',
		'daysToAccept' => 'Days to Accept', 'daysToReject' => 'Days to Reject', 'daysToDecision' => 'Days to First Editorial Decision',
		'submissionsReceived' => 'Submissions Received', 'submissionsPublished' => 'Articles Published',
	];
	const PERIODS = ['last' => 'Last Year', '12' => 'Last 12 Months', 'year' => 'This Year', 'all' => ''];

	private $theme;
	public function __construct($theme) { $this->theme = $theme; }

	private static function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

	/** @return array kunci => angka siap tampil; yang belum punya data tidak ikut */
	public function values($cid, $period, $fresh = false) {
		$args = ['contextIds' => [(int) $cid]]; $y = (int) date('Y');
		if ($period === 'last') $args += ['dateStart' => ($y - 1) . '-01-01', 'dateEnd' => ($y - 1) . '-12-31'];
		elseif ($period === 'year') $args += ['dateStart' => $y . '-01-01', 'dateEnd' => date('Y-m-d')];
		elseif ($period === '12') $args += ['dateStart' => date('Y-m-d', strtotime('-12 months')), 'dateEnd' => date('Y-m-d')];
		$key = 'fig-' . (int) $cid . '-' . $period . '-' . $y;
		if (!$fresh && ($c = $this->theme->_cacheGet($key, 21600)) !== null) return $c;
		$v = [];
		foreach (Services::get('editorialStats')->getOverview($args) as $r) $v[$r['key']] = $r['value'];
		$out = []; $decided = ($v['acceptanceRate'] ?? 0) + ($v['declineRate'] ?? 0) > 0;
		foreach (self::KEYS as $k => $label) {
			$n = $v[$k] ?? 0;
			if (substr($k, -4) === 'Rate') { if ($decided) $out[$k] = round($n * 100) . '%'; }
			elseif ($n > 0) $out[$k] = strpos($k, 'days') === 0 ? (int) $n . ((int) $n === 1 ? ' day' : ' days') : (string) (int) $n;
		}
		$this->theme->_cachePut($key, $out);
		return $out;
	}

	/** Bagian beranda; script tema menaruhnya di tempat kotak lama. */
	public function html($cid) {
		$t = $this->theme; $boxes = '';
		$box = function ($n, $label, $url = '') {
			$num = '<span class="number">' . self::e($n) . '</span>';
			return '<div class="stat_box">' . ($url !== '' ? '<a href="' . self::e($url) . '" target="_blank" rel="noopener">' . $num . '</a>' : $num) . '<span class="label">' . self::e($label) . '</span></div>';
		};
		foreach (explode("\n", $t->extra('chFigOwn')) as $l) {
			$p = array_map('trim', explode('|', $l)) + ['', '', ''];
			if ($p[0] !== '') $boxes .= $box($p[0], $p[1], preg_match('#^https?://[^\s"<>]+$#i', $p[2]) ? $p[2] : '');
		}
		$period = $t->extra('chFigPeriod'); $show = explode(',', $t->extra('chFigShow'));
		try { $vals = $this->values($cid, $period); } catch (\Throwable $e) { error_log('CHEESA Theme figures: ' . $e->getMessage()); $vals = []; }
		foreach (self::KEYS as $k => $label) {
			if (in_array($k, $show, true) && isset($vals[$k])) $boxes .= $box($vals[$k], $label . (self::PERIODS[$period] !== '' ? ' (' . self::PERIODS[$period] . ')' : ''));
		}
		return $boxes === '' ? '' : '<div class="ch-figs" hidden><div class="journal-stats-grid">' . $boxes . '</div></div>';
	}

	/** Kotak bukan statistik (misalnya "Sinta 1") yang sudah ada di Additional content, supaya tidak perlu diketik ulang. */
	public static function oldOwn($html) {
		if (strpos((string) $html, 'stat_box') === false || !class_exists('DOMDocument')) return '';
		$d = new DOMDocument(); $was = libxml_use_internal_errors(true);
		$d->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>'); libxml_clear_errors(); libxml_use_internal_errors($was);
		$x = new DOMXPath($d); $out = [];
		$has = function ($c) { return 'contains(concat(" ",normalize-space(@class)," ")," ' . $c . ' ")'; };
		foreach ($x->query('//*[' . $has('stat_box') . ']') as $b) {
			$t = function ($q) use ($x, $b) { $n = $x->query($q, $b)->item(0); return $n ? trim(str_replace('|', ' ', preg_replace('/\s+/u', ' ', $n->textContent))) : ''; };
			$n = $t('.//*[' . $has('number') . ']'); $l = $t('.//*[' . $has('label') . ']'); $a = $x->query('.//a[@href]', $b)->item(0);
			if ($n === '' || preg_match('/reject|declin|accept(ance)?\b|first .*decision|submissions? received|articles? published/i', $l)) continue;
			$out[] = rtrim($n . '|' . $l . '|' . ($a ? trim($a->getAttribute('href')) : ''), '|');
		}
		return implode("\n", $out);
	}
}
