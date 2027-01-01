<?php

/**
 * @file plugins/themes/cheesaNovelty/classes/widgets/CheesaScopusMatch.inc.php
 *
 * Mencocokkan baris Scopus dengan artikel di OJS. Fungsi murni tanpa akses database.
 *
 * 1. Judul sama (tanpa membedakan huruf besar/kecil dan tanda baca).
 * 2. Bila judul berbeda (Scopus sering mencatat judul terjemahan) atau kosong: penulis pertama harus sama-sama
 *    penulis pertama, sebagian besar penulis harus sama, volume/nomor harus cocok, dan hanya boleh ada satu artikel yang memenuhi.
 *    Bila ada beberapa, judul yang jelas paling mirip dipakai; bila tetap ragu, tidak ditautkan.
 */

class CheesaScopusMatch {

	/** @var array [id, title, titles[], authors [nama, urut], volume, number, year, pages] */
	private $articles = [];
	/** @var array kunci judul => id */
	private $byTitle = [];

	public function __construct($articles) {
		foreach ($articles as $a) {
			$a['keys'] = array_values(array_filter(array_map([__CLASS__, 'titleKey'], $a['titles'])));
			$a['names'] = self::nameTokens(implode(' ', $a['authors']), false);
			$a['first'] = self::nameTokens((string) reset($a['authors']), false);
			$this->articles[$a['id']] = $a;
			foreach ($a['keys'] as $k) if (strlen($k) >= 15) $this->byTitle[$k] = $a['id'];
		}
	}

	/** @param array $r title, authors, source, year  @return array|null artikel OJS */
	public function find($r) {
		$key = self::isUntitled($r['title']) ? '' : self::titleKey($r['title']);
		if (isset($this->byTitle[$key])) return $this->articles[$this->byTitle[$key]];

		$people = [];
		foreach (explode(',', str_replace('...', '', $r['authors'])) as $p) {
			$t = self::nameTokens($p, true);
			if ($t) $people[] = $t;
		}
		list($vol, $no) = self::volNo($r['source']);
		if (!$people || ($vol === '' && $no === '')) return null;

		$hits = [];
		foreach ($this->articles as $id => $a) {
			if (!self::sameIssue($a, $vol, $no, (int) $r['year'])) continue;
			$same = 0;
			foreach ($people as $i => $tokens) {
				$known = self::anyKnown($tokens, $i === 0 ? $a['first'] : $a['names']);
				if ($i === 0 && !$known) continue 2;
				$same += $known ? 1 : 0;
			}
			if ($same / count($people) < 0.6) continue;
			$sim = 0;
			foreach ($a['keys'] as $k) $sim = max($sim, self::similarity($key, $k));
			$hits[$id] = $sim;
		}
		if (!$hits) return null;
		arsort($hits);
		$ids = array_keys($hits);
		$sims = array_values($hits);
		if (count($ids) > 1 && !($sims[0] >= 0.7 && $sims[0] - $sims[1] >= 0.2)) return null;
		return $this->articles[$ids[0]];
	}

	/** Volume dan nomor harus cocok. Scopus kadang mencatat halaman awal sebagai volume; itu diterima bila tahunnya sama. */
	private static function sameIssue($a, $vol, $no, $year) {
		if ($no !== '' && (string) $a['number'] !== $no) return false;
		$near = !$year || !$a['year'] || abs($year - $a['year']) <= 1;
		if ($vol === '') return $year && $year === (int) $a['year'];
		if ((string) $a['volume'] === $vol) return $near;
		return $no === '' && $year && $year === (int) $a['year'] && preg_match('/^\s*' . $vol . '(?!\d)/', (string) $a['pages']);
	}

	/** Judul tanpa tag, tanda baca, dan beda huruf besar/kecil. */
	public static function titleKey($title) {
		$t = html_entity_decode(strip_tags((string) $title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$t = str_replace(['₀', '₁', '₂', '₃', '₄', '₅', '₆', '₇', '₈', '₉'], range(0, 9), $t);
		return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($t, 'UTF-8'));
	}

	public static function isUntitled($title) {
		return trim($title) === '' || preg_match('/^\[?no title available\]?$/i', trim($title));
	}

	/** "Cheesa Chem Eng Res Artic, 4(2)" -> ['4', '2'] */
	public static function volNo($source) {
		if (!preg_match('/,\s*(\d+)?\s*(?:\(([^()]+)\))?\s*$/', (string) $source, $m)) return ['', ''];
		return [$m[1] ?? '', trim($m[2] ?? '')];
	}

	/** Bagian nama yang utuh; inisial dibuang ("Santi S. S.", "Sudarni DHA" -> santi / sudarni). */
	private static function nameTokens($text, $dropInitials) {
		$out = [];
		foreach (preg_split('/[\s\-.,;]+/u', str_replace(['’', '‘', "'", '`'], '', (string) $text)) as $w) {
			if (mb_strlen($w, 'UTF-8') < 3 || ($dropInitials && !preg_match('/\p{Ll}/u', $w))) continue;
			$out[] = mb_strtolower($w, 'UTF-8');
		}
		return array_values(array_unique($out));
	}

	/** Nama sama, atau beda satu huruf pada nama yang cukup panjang (salah ketik). */
	private static function anyKnown($tokens, $names) {
		foreach ($tokens as $t) {
			foreach ($names as $n) {
				if ($t === $n || (strlen($t) >= 6 && strlen($n) >= 6 && levenshtein($t, $n) <= 1)) return true;
			}
		}
		return false;
	}

	/** 0..1; judul yang memuat seluruh judul lain dihitung sama. */
	private static function similarity($a, $b) {
		if ($a === '' || $b === '') return 0;
		$short = strlen($a) < strlen($b) ? $a : $b;
		if (strlen($short) >= 30 && strpos($short === $a ? $b : $a, $short) !== false) return 1;
		similar_text($a, $b, $pct);
		return $pct / 100;
	}
}
