<?php

/** Kartu dewan editor (data dari dashboard tema). */
class CheesaThemeBoard {

	const LINKS = ['orcid' => 'ORCID', 'scholar' => 'Google Scholar', 'scopus' => 'Scopus', 'sinta' => 'SINTA'];

	/** Nama negara yang lazim, pengganti nama resmi ISO yang panjang. */
	const SHORT = ['KR' => 'South Korea', 'TW' => 'Taiwan', 'VN' => 'Vietnam', 'IR' => 'Iran', 'RU' => 'Russia', 'TZ' => 'Tanzania', 'SY' => 'Syria', 'LA' => 'Laos', 'BO' => 'Bolivia', 'VE' => 'Venezuela', 'MD' => 'Moldova', 'PS' => 'Palestine', 'BN' => 'Brunei'];

	public static function rows($json) {
		$d = json_decode((string) $json, true);
		return is_array($d) ? array_values(array_filter($d, function ($r) { return is_array($r) && trim((string) ($r['name'] ?? '')) !== ''; })) : [];
	}

	/** Halaman penuh: orang dengan peran yang sama dikumpulkan di bawah judul perannya. */
	public static function page($rows, $countryName, $reviewers = false) {
		if ($reviewers) return self::cards($rows, $countryName, false);
		$roles = array_map(function ($r) { return trim((string) ($r['role'] ?? '')); }, $rows);
		if (count(array_unique($roles)) === count($roles) || count(array_unique($roles)) === 1) return self::cards($rows, $countryName);
		$groups = []; $out = '';
		foreach ($rows as $n => $r) $groups[$roles[$n]][] = $r;
		foreach ($groups as $role => $list) {
			$first = $out === '';
			if ((string) $role !== '') $out .= '<h2 class="ch-board-group">' . htmlspecialchars((string) $role, ENT_QUOTES, 'UTF-8') . '</h2>';
			foreach ($list as $k => $x) $list[$k]['role'] = '';
			$out .= self::cards($list, $countryName, $first && count($list) === 1);
		}
		return $out;
	}

	public static function cards($rows, $countryName, $lead = true) {
		$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
		$out = '<div class="ch-board-grid" role="list">';
		foreach ($rows as $n => $r) {
			$r += ['name' => '', 'role' => '', 'aff' => '', 'cc' => '', 'photo' => '', 'other' => ''];
			$ini = '';
			foreach (array_slice(preg_split('/\s+/u', preg_replace('/^((prof|dr|ir|assoc|mr|mrs|ms|apt|drs)\b\.?\s*)+/iu', '', $r['name'])) ?: [], 0, 2) as $w) $ini .= mb_strtoupper(mb_substr($w, 0, 1));
			$out .= '<div role="listitem" class="ch-board-card' . ($lead && $n === 0 ? ' is-lead' : '') . '"><span class="ch-board-ph"><span class="ch-board-hex">'
				. ($r['photo'] ? '<img src="' . $h($r['photo']) . '" alt="" loading="lazy" referrerpolicy="no-referrer">' : '<b aria-hidden="true">' . $h($ini) . '</b>') . '</span></span><div class="ch-board-tx">'
				. ($r['role'] ? '<span class="ch-board-role">' . $h($r['role']) . '</span>' : '') . '<strong class="ch-board-name">' . $h($r['name']) . '</strong>'
				. ($r['aff'] ? '<span class="ch-board-aff">' . $h($r['aff']) . '</span>' : '');
			if ($r['cc']) $out .= '<span class="ch-board-cc"><img class="ch-cflag" src="https://flagcdn.com/w40/' . $h(strtolower($r['cc'])) . '.png" alt="" width="20" loading="lazy"> ' . $h($countryName($r['cc'])) . '</span>';
			$l = '';
			foreach (self::LINKS as $k => $t) if (!empty($r[$k])) $l .= '<a href="' . $h($r[$k]) . '" target="_blank" rel="noopener">' . $t . '</a>';
			foreach (array_filter(explode("\n", (string) $r['other'])) as $u) $l .= '<a href="' . $h($u) . '" target="_blank" rel="noopener">' . $h(preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST))) . '</a>';
			$out .= ($l ? '<span class="ch-board-links">' . $l . '</span>' : '') . '</div></div>';
		}
		return $out . '</div>';
	}
}
