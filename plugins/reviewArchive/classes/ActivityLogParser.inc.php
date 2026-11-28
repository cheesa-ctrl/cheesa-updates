<?php

/**
 * @file plugins/generic/reviewArchive/classes/ActivityLogParser.inc.php
 *
 * Distributed under the GNU GPL v3.
 *
 * @class ActivityLogParser
 * @ingroup plugins_generic_reviewArchive
 *
 * @brief Parse the HTML of an OJS submission "Activity log" grid (event log)
 *        into a simple table of rows, for migrated articles whose log did not
 *        travel with the Native XML import. Tolerant: it reads whatever table
 *        is pasted, using the header labels (Date / User / Event, or their
 *        localized equivalents) and falling back to column position.
 */

class ActivityLogParser {

	/**
	 * @param $html string pasted activity-log HTML
	 * @return array ['columns' => [labels...], 'rows' => [[cell, cell, ...], ...]]
	 */
	public static function parse($html) {
		$html = trim((string) $html);
		$empty = ['columns' => [], 'rows' => []];
		if ($html === '' || !class_exists('DOMDocument')) return $empty;

		$html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

		$prev = libxml_use_internal_errors(true);
		$doc = new DOMDocument();
		$ok = $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
		libxml_clear_errors();
		libxml_use_internal_errors($prev);
		if (!$ok) return $empty;

		$xp = new DOMXPath($doc);

		// Pick the table: prefer one that holds grid rows, else the first table
		// with more than one row.
		$table = null;
		$tables = $xp->query('//table');
		foreach ($tables as $t) {
			if ($xp->query(".//tr[contains(concat(' ', normalize-space(@class), ' '), ' gridRow ')]", $t)->length) {
				$table = $t;
				break;
			}
		}
		if (!$table) {
			foreach ($tables as $t) {
				if ($xp->query('.//tr', $t)->length > 1) { $table = $t; break; }
			}
		}
		if (!$table) return $empty;

		// Columns from the header.
		$columns = [];
		foreach ($xp->query('.//thead//th', $table) as $th) {
			$columns[] = self::_clean($th->textContent);
		}

		// Data rows.
		$rows = [];
		$gridRows = $xp->query(".//tr[contains(concat(' ', normalize-space(@class), ' '), ' gridRow ')]", $table);
		$trs = $gridRows->length ? $gridRows : $xp->query('.//tbody/tr', $table);
		foreach ($trs as $tr) {
			$cls = $tr->getAttribute('class');
			if (strpos($cls, 'row_controls') !== false || strpos($cls, 'empty') !== false) continue;
			$tds = [];
			foreach ($tr->childNodes as $c) {
				if ($c->nodeType === XML_ELEMENT_NODE && strtolower($c->nodeName) === 'td') $tds[] = $c;
			}
			if (!$tds) continue;
			$cells = [];
			foreach ($tds as $td) $cells[] = self::_cellText($xp, $td);
			// Skip rows that are entirely empty.
			$nonEmpty = false;
			foreach ($cells as $v) { if ($v !== '') { $nonEmpty = true; break; } }
			if (!$nonEmpty) continue;
			$rows[] = $cells;
		}

		if (!$rows) return $empty;
		// If no header was found, synthesise generic column names.
		if (!$columns) {
			$n = 0;
			foreach ($rows as $r) $n = max($n, count($r));
			for ($i = 1; $i <= $n; $i++) $columns[] = 'Kolom ' . $i;
		}
		return ['columns' => $columns, 'rows' => $rows];
	}

	/**
	 * Readable text of a grid cell: prefer its label spans, else textContent.
	 * @param $xp DOMXPath
	 * @param $td DOMNode
	 * @return string
	 */
	protected static function _cellText($xp, $td) {
		$labels = $xp->query(".//span[contains(concat(' ', normalize-space(@class), ' '), ' label ')]", $td);
		if ($labels->length) {
			$parts = [];
			foreach ($labels as $l) {
				$t = self::_clean(self::_withBreaks($l));
				if ($t !== '') $parts[] = $t;
			}
			if ($parts) return implode(' ', $parts);
		}
		return self::_clean(self::_withBreaks($td));
	}

	/**
	 * textContent with <br>/<p> turned into spaces (activity entries are short).
	 * @param $node DOMNode
	 * @return string
	 */
	protected static function _withBreaks($node) {
		$doc = $node->ownerDocument;
		$html = '';
		foreach ($node->childNodes as $c) $html .= $doc->saveHTML($c);
		$html = preg_replace('#<\s*(br|/p|/div)\b[^>]*>#i', ' ', $html);
		return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}

	/**
	 * Collapse whitespace.
	 * @param $s string
	 * @return string
	 */
	protected static function _clean($s) {
		$s = str_replace("\xC2\xA0", ' ', (string) $s);
		return trim(preg_replace('/\s+/u', ' ', $s));
	}
}
