<?php

/** Kartu dewan editor (data dari dashboard tema). */
class CheesaThemeBoard {

	const LINKS = ['orcid' => 'ORCID', 'scholar' => 'Google Scholar', 'scopus' => 'Scopus', 'sinta' => 'SINTA'];

	public static function rows($json) {
		$d = json_decode((string) $json, true);
		return is_array($d) ? array_values(array_filter($d, function ($r) { return is_array($r) && trim((string) ($r['name'] ?? '')) !== ''; })) : [];
	}

	public static function cards($rows, $countryName) {
		$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
		$out = '<div class="ch-board-grid" role="list">';
		foreach ($rows as $n => $r) {
			$ini = '';
			foreach (array_slice(preg_split('/\s+/u', preg_replace('/^((prof|dr|ir|assoc|mr|mrs|ms|apt|drs)\b\.?\s*)+/iu', '', $r['name'])) ?: [], 0, 2) as $w) $ini .= mb_strtoupper(mb_substr($w, 0, 1));
			$out .= '<div role="listitem" class="ch-board-card' . ($n === 0 ? ' is-lead' : '') . '"><span class="ch-board-ph"><span class="ch-board-hex">'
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
