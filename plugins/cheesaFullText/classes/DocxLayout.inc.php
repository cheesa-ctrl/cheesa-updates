<?php

/**
 * @file plugins/generic/cheesaFullText/classes/DocxLayout.inc.php
 *
 * Menata naskah DOCX mengikuti berkas referensi DOCX (template atau artikel jurnal yang sudah jadi). Tanpa library luar.
 *
 *  - analyze(): mengenali peran tiap paragraf di referensi (judul, penulis, abstrak, heading, isi, keterangan gambar, dst.)
 *  - build():   memakai berkas referensi sebagai dasar (ukuran halaman, margin, kolom, header/footer, style, logo), mengisi bagian
 *               depan dari metadata OJS, lalu menyusun ulang isi naskah dengan format yang dipelajari dari referensi.
 *
 * Yang tidak bisa diisi otomatis ditandai kuning di hasil dan dicatat di laporan, supaya data artikel lama tidak ikut terbit.
 */

require_once(__DIR__ . '/DocxToJats.inc.php');
require_once(__DIR__ . '/DocxLayoutPackage.inc.php');

class DocxLayout {

	const W = DocxLayoutPackage::W;
	const R = DocxLayoutPackage::R;
	const M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
	const A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
	const WP = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
	const MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';
	const VML = 'urn:schemas-microsoft-com:vml';
	const DOCPART = 'word/document.xml';

	/** peran => nama yang tampil di halaman pengelola */
	const ROLES = [
		'title' => 'Title', 'authors' => 'Authors', 'affiliation' => 'Affiliation (first line)', 'email' => 'Corresponding author / e-mail',
		'abstract' => 'Abstract text', 'keywords' => 'Keywords',
		'h1' => 'Heading 1 (first section, e.g. Introduction)', 'h2' => 'Heading 2', 'h3' => 'Heading 3', 'body' => 'Body paragraph',
		'figcap' => 'Figure caption', 'tblcap' => 'Table caption', 'refhead' => 'References heading', 'ref' => 'Reference item',
	];

	const INTRO = '/^(?:(?:\d+|[IVX]+|[A-Z])[.)]?\s+)?(?:introduction|pendahuluan|background|latar\s+belakang)\s*[:.]?$/iu';
	const REFHEAD = '/^(?:(?:\d+|[IVX]+|[A-Z])[.)]?\s+)?(?:references?|bibliography|daftar\s*pustaka|referensi|literature\s+cited)\s*[:.]?$/iu';
	const ABSHEAD = '/^\s*(abstract|abstrak|summary|ringkasan)\b\s*([:.\x{2014}\x{2013}-]*)\s*/iu';
	const KWHEAD = '/^\s*(?:index\s+terms|key\s*-?\s*words?|kata[\s-]*kunci)\b\s*[:.\x{2014}\x{2013}-]*\s*/iu';
	const FIGCAP = '/^\s*((?:Fig(?:ure)?\.?|Gambar)\s*\d+[a-z]?)\s*(?:[.:]\s*|\s+(?=\p{Lu})|$)/u';
	const TBLCAP = '/^\s*((?:Table|Tabel|TABLE|TABEL)\s*(?:\d+[a-z]?|[IVX]+))\s*(?:[.:]\s*|\s+(?=\p{Lu})|$)/u';
	/** nomor di depan judul bagian */
	const HEADNUM = '/^\s*(?:\d+(?:\.\d+)*[.)]?|[IVX]+[.)]|[A-Z][.)])\s+(?=\S)/u';
	/** bagian penutup yang lazimnya tidak bernomor */
	const UNNUMBERED = '/^(?:acknowledg|ucapan\s+terima|references?$|bibliograph|daftar\s*pustaka|referensi|literature\s+cited|funding|data\s+availab|declaration|conflicts?\s+of|competing|credit\s+author|authors?\'?\s+contrib|ethic|appendi|lampiran|nomenclature|abbreviations?|ai\s+usage)/iu';
	const MONTHS = '(?:January|February|March|April|May|June|July|August|September|October|November|December|Januari|Februari|Maret|Mei|Juni|Juli|Agustus|Oktober|Desember|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sept?|Oct|Nov|Dec)';
	const MONTHS_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

	const RPR_ORDER = ['rStyle', 'rFonts', 'b', 'bCs', 'i', 'iCs', 'caps', 'smallCaps', 'strike', 'dstrike', 'outline', 'shadow', 'emboss', 'imprint', 'noProof', 'snapToGrid', 'vanish', 'webHidden', 'color', 'spacing', 'w', 'kern', 'position', 'sz', 'szCs', 'highlight', 'u', 'effect', 'bdr', 'shd', 'fitText', 'vertAlign', 'rtl', 'cs', 'em', 'lang', 'eastAsianLayout', 'specVanish', 'oMath'];
	const PPR_ORDER = ['pStyle', 'keepNext', 'keepLines', 'pageBreakBefore', 'framePr', 'widowControl', 'numPr', 'suppressLineNumbers', 'pBdr', 'shd', 'tabs', 'suppressAutoHyphens', 'kinsoku', 'wordWrap', 'overflowPunct', 'topLinePunct', 'autoSpaceDE', 'autoSpaceDN', 'bidi', 'adjustRightInd', 'snapToGrid', 'spacing', 'ind', 'contextualSpacing', 'mirrorIndents', 'suppressOverlap', 'jc', 'textDirection', 'textAlignment', 'textboxTightWrap', 'outlineLvl', 'divId', 'cnfStyle', 'rPr', 'sectPr', 'pPrChange'];
	const SECT_ORDER = ['headerReference', 'footerReference', 'footnotePr', 'endnotePr', 'type', 'pgSz', 'pgMar', 'paperSrc', 'pgBorders', 'lnNumType', 'pgNumType', 'cols', 'formProt', 'vAlign', 'noEndnote', 'titlePg', 'textDirection', 'bidi', 'rtlGutter', 'docGrid', 'printerSettings', 'sectPrChange'];
	const TBLPR_ORDER = ['tblStyle', 'tblpPr', 'tblOverlap', 'bidiVisual', 'tblStyleRowBandSize', 'tblStyleColBandSize', 'tblW', 'jc', 'tblCellSpacing', 'tblInd', 'tblBorders', 'shd', 'tblLayout', 'tblCellMar', 'tblLook'];

	/** @var DocxLayoutPackage */ private $ref;
	/** @var DocxLayoutPackage */ private $ms;
	private $doc;            // DOMDocument referensi = hasil
	private $paras = [];     // semua paragraf referensi, urut dokumen
	private $info = [];      // keterangan tiap paragraf
	private $roles = [];
	private $fmt = [];
	private $styles = [];    // gaya referensi
	private $msStyles = [];
	private $warnings = [];
	private $filled = [];
	private $stats = ['sections' => 0, 'figures' => 0, 'tables' => 0, 'equations' => 0, 'references' => 0, 'footnotes' => 0];
	private $meta = [];
	private $imgN = 0;
	private $imgCache = [];
	private $numMap = [];
	private $linkMap = [];
	private $colW = 9000;
	private $fullW = 9000;
	private $xps = [];

	/* ================================================================== analisis referensi */

	/** @return array ['paras','roles','page','tokens','warnings'] untuk halaman pemeriksaan */
	public function analyze($refPath, array $override = []) {
		$this->open($refPath, $override);
		$list = [];
		foreach ($this->info as $i => $x) if ($x['text'] !== '') $list[] = ['i' => $i, 'text' => mb_substr($x['text'], 0, 110), 'desc' => $this->describe($x)];
		$s = $this->bodySect();
		list($full, , $n) = $this->widths($s);
		$sz = $this->kid($s, 'pgSz');
		$w = $sz ? (int) $this->at($sz, 'w') : 11906; $h = $sz ? (int) $this->at($sz, 'h') : 16838;
		$r = ['paras' => $list, 'roles' => $this->roles, 'tokens' => $this->tokens(),
			'page' => round($w / 567, 1) . ' × ' . round($h / 567, 1) . ' cm, ' . $n . ($n > 1 ? ' columns' : ' column') . ', text width ' . round($full / 567, 1) . ' cm',
			'warnings' => $this->warnings];
		$this->ref->zip->close();
		return $r;
	}

	private function open($refPath, array $override) {
		$this->ref = new DocxLayoutPackage($refPath, 'reference file');
		$this->doc = $this->ref->xml(self::DOCPART);
		// salinan tampilan lama (mc:Fallback) berisi teks yang sama; dibuang supaya teks artikel lama tidak tertinggal
		foreach ($this->q('//mc:Fallback', $this->doc) as $f) $f->parentNode->removeChild($f);
		$this->styles = $this->readStyles($this->ref);
		$this->paras = $this->q('//w:body//w:p', $this->doc);
		foreach ($this->paras as $i => $p) $this->info[$i] = $this->inspect($p);
		$this->roles = $this->detect();
		// template dengan penanda {{...}}: bagian depan diisi lewat penanda, jadi tidak perlu ditebak
		if ($this->tokens()) foreach (['title', 'authors', 'affiliation', 'email', 'abstract', 'keywords'] as $k) unset($this->roles[$k]);
		foreach ($override as $role => $i) {
			if (!isset(self::ROLES[$role])) continue;
			if ((int) $i < 0) unset($this->roles[$role]);
			elseif (isset($this->paras[(int) $i])) $this->roles[$role] = (int) $i;
		}
		if (!$this->tokens()) foreach (['h1' => 'first section heading (e.g. Introduction)', 'body' => 'body paragraph'] as $k => $n) {
			if (!isset($this->roles[$k])) $this->warnings[] = 'Reference: the ' . $n . ' was not recognised. Set it on the reference check page.';
		}
	}

	private function tokens() {
		$t = [];
		foreach ($this->info as $x) if (preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/i', $x['text'], $m)) foreach ($m[1] as $k) $t[strtolower($k)] = true;
		return array_keys($t);
	}

	private function inspect($p) {
		$pPr = $this->kid($p, 'pPr');
		$sid = $this->val($pPr, 'pStyle'); if ($sid === '') $sid = $this->styles['_default'] ?? '';
		$st = $this->styles[$sid] ?? [];
		$run = $this->mainRun($p);
		$rPr = $run ? $this->kid($run, 'rPr') : null;
		$size = $this->val($rPr, 'sz'); if ($size === '') $size = $st['sz'] ?? ($this->styles['_sz'] ?? 20);
		$rf = $rPr ? $this->kid($rPr, 'rFonts') : null; $font = $rf ? $this->at($rf, 'ascii') : '';
		$b = $rPr ? $this->kid($rPr, 'b') : null; $i = $rPr ? $this->kid($rPr, 'i') : null;
		$jc = $this->val($pPr, 'jc'); if ($jc === '') $jc = $st['jc'] ?? '';
		$num = $pPr ? $this->kid($pPr, 'numPr') : null;
		$numId = $num && $this->kid($num, 'numId') ? $this->val($num, 'numId') : ($st['num'] ?? '');
		$ol = $this->val($pPr, 'outlineLvl');
		$lvl = $ol !== '' ? (int) $ol + 1 : ($st['lvl'] ?? 0);
		$inTable = false; $inBox = false;
		for ($n = $p->parentNode; $n && $n->nodeType === XML_ELEMENT_NODE; $n = $n->parentNode) { if ($n->localName === 'tbl') $inTable = true; if ($n->localName === 'txbxContent') $inBox = true; }
		$ind = $pPr ? $this->kid($pPr, 'ind') : null;
		return [
			'text' => $this->norm($this->text($p)), 'style' => $sid, 'styleName' => $st['name'] ?? '', 'sz' => (int) $size, 'font' => $font !== '' ? $font : ($st['font'] ?? ''),
			'b' => $b ? $this->on($b) : !empty($st['b']), 'i' => $i ? $this->on($i) : !empty($st['i']), 'jc' => $jc,
			'num' => $numId !== '' && $numId !== '0', 'lvl' => $lvl <= 3 ? $lvl : 0, 'table' => $inTable, 'box' => $inBox,
			'math' => (bool) $this->q('.//m:oMath', $p),
			'sig' => $sid . '|' . $size . '|' . $jc . '|' . ($ind ? $this->at($ind, 'firstLine') . ',' . $this->at($ind, 'left') . ',' . $this->at($ind, 'hanging') : ''),
		];
	}

	private function describe($x) {
		$d = [];
		if ($x['styleName'] !== '') $d[] = $x['styleName'];
		$d[] = ($x['sz'] / 2) . ' pt' . ($x['font'] !== '' ? ' ' . $x['font'] : '');
		if ($x['b']) $d[] = 'bold';
		if ($x['i']) $d[] = 'italic';
		if ($x['jc'] !== '') $d[] = $x['jc'] === 'both' ? 'justified' : $x['jc'];
		return implode(', ', $d);
	}

	/** paragraf ini judul abstrak, atau abstrak yang diawali "Abstract:" */
	private function isAbs($t) {
		return preg_match(self::ABSHEAD, $t, $m) && (mb_strlen($m[0]) >= mb_strlen($t) || $m[2] !== '' || mb_strlen($t) > 200) ? $m : null;
	}

	private function detect() {
		$r = []; $I = $this->info; $n = count($I);
		$h1 = null; $abs = null;
		for ($i = 0; $i < $n; $i++) {
			if ($I[$i]['text'] === '') continue;
			if ($abs === null && $this->isAbs($I[$i]['text'])) $abs = $i;
			if ($h1 === null && preg_match(self::INTRO, $I[$i]['text'])) $h1 = $i;
		}
		if ($h1 === null) for ($i = $abs === null ? 0 : $abs + 1; $i < $n; $i++) {       // tidak ada "Introduction": heading pertama sesudah abstrak
			$t = $I[$i]['text'];
			if ($t === '' || $I[$i]['table'] || $I[$i]['box'] || preg_match(self::KWHEAD, $t) || $this->isAbs($t)) continue;
			if (($I[$i]['lvl'] > 0 && $abs !== null) || (preg_match('/^(?:1|I)\.?\s+\p{Lu}/u', $t) && mb_strlen($t) < 90)) { $h1 = $i; break; }
		}
		if ($h1 !== null) $r['h1'] = $h1;
		$lim = $h1 === null ? $n : $h1;
		$frontEnd = min($lim, $abs === null ? $n : $abs);

		// judul: style Title, atau huruf terbesar sebelum abstrak
		$best = null;
		for ($i = 0; $i < $frontEnd; $i++) {
			$x = $I[$i]; $len = mb_strlen($x['text']);
			if ($len < 15 || $len > 400 || preg_match('#https?://|issn|10\.\d{4}/|\bvol\b|www\.|@#i', $x['text'])) continue;
			$score = $x['sz'] + (preg_match('/^(title|judul)$|(paper|article)[\s_-]*title/i', $x['styleName']) ? 100 : 0) + ($len > 30 ? 2 : 0);
			if ($best === null || $score > $best[0]) $best = [$score, $i];
		}
		if ($best) {
			$ti = $r['title'] = $best[1]; $same = true; $auth = null;
			for ($i = $ti + 1; $i < $frontEnd; $i++) {
				$t = $I[$i]['text']; if ($t === '') continue;
				if ($same && $I[$i]['sz'] === $I[$ti]['sz'] && $I[$i]['b'] === $I[$ti]['b'] && $I[$i]['style'] === $I[$ti]['style'] && !preg_match('/\d\s*[,*]|,.*,/', $t)) continue;   // judul dua baris
				$same = false;
				if ($this->isMetaLine($t)) continue;
				if (strpos($t, '@') !== false) { if (!isset($r['email'])) $r['email'] = $i; continue; }
				if ($auth === null) { $auth = $r['authors'] = $i; continue; }
				// nama penulis bisa beberapa baris; afiliasi memuat kata lembaga atau formatnya berbeda
				if (!isset($r['affiliation']) && (preg_match('/universi|institut|depart|facult|fakultas|jurusan|prodi|program|school|politeknik|polytechnic|college|cent(?:er|re)|laborator|badan|jalan|jl\./iu', $t) || $I[$i]['sig'] !== $I[$auth]['sig'] || $I[$i]['i'] !== $I[$auth]['i'])) $r['affiliation'] = $i;
			}
		}
		if ($abs !== null) {
			$m = $this->isAbs($I[$abs]['text']);
			if (mb_strlen($I[$abs]['text']) - mb_strlen($m[0]) > 40) $r['abstract'] = $abs;    // "Abstract: ..." satu paragraf
			else for ($i = $abs + 1; $i < $lim; $i++) if (mb_strlen($I[$i]['text']) > 120) { $r['abstract'] = $i; break; }
		}
		for ($i = 0; $i < $lim; $i++) {
			if (!isset($r['keywords']) && preg_match(self::KWHEAD, $I[$i]['text'])) $r['keywords'] = $i;
			if (!isset($r['email']) && strpos($I[$i]['text'], '@') !== false && !$this->isMetaLine($I[$i]['text'])) $r['email'] = $i;
		}
		if ($h1 === null) return $r;

		$refh = null;
		for ($i = $n - 1; $i > $h1; $i--) if (preg_match(self::REFHEAD, $I[$i]['text'])) { $refh = $i; break; }
		$end = $refh === null ? $n : $refh;
		$sig = [];
		$most = function (array $g) { uasort($g, function ($a, $b) { return count($b) - count($a); }); $f = reset($g); return $f[0]; };
		for ($i = $h1 + 1; $i < $end; $i++) {
			$x = $I[$i]; $t = $x['text'];
			if ($t === '' || $x['box']) continue;
			if (preg_match(self::FIGCAP, $t) && mb_strlen($t) < 600) { if (!isset($r['figcap'])) $r['figcap'] = $i; continue; }
			if (preg_match(self::TBLCAP, $t) && mb_strlen($t) < 600) { if (!isset($r['tblcap'])) $r['tblcap'] = $i; continue; }
			if ($x['table'] || $x['math']) continue;
			if (mb_strlen($t) < 120) {
				$lv = 0;
				if (preg_match('/^\d+\.\d+\.\d+\.?\s+\S/u', $t)) $lv = 3;
				elseif (preg_match('/^\d+\.\d+\.?\s+\p{L}/u', $t)) $lv = 2;
				elseif ($x['lvl'] > 1) $lv = $x['lvl'];
				elseif ($x['lvl'] !== 1 && $x['sig'] !== $I[$h1]['sig'] && !preg_match('/[.;:,]$/u', $t) && ($x['b'] || $x['i'])) $lv = 2;
				if ($lv && !isset($r['h' . $lv])) $r['h' . $lv] = $i;
			}
			if (mb_strlen($t) > 160 && !$x['num']) $sig[$x['sig']][] = $i;
		}
		if ($sig) $r['body'] = $most($sig);
		if ($refh !== null) {
			$r['refhead'] = $refh; $sig = [];
			for ($i = $refh + 1; $i < $n; $i++) if (mb_strlen($I[$i]['text']) > 30 && !$I[$i]['table']) $sig[$I[$i]['sig']][] = $i;
			if ($sig) $r['ref'] = $most($sig);
		}
		return $r;
	}

	private function isMetaLine($t) {
		return preg_match('#^\s*(?:received|submitted|revised|accepted|published|available|diterima|disetujui|direvisi|article\s+(?:info|history)|informasi|doi\b|https?://|how\s+to\s+cite|cara\s+(?:sitasi|mengutip)|issn|vol)#iu', $t) || preg_match('#10\.\d{4,9}/#', $t);
	}

	/* ================================================================== format per peran */

	private function learn() {
		$F = [];
		foreach (array_keys(self::ROLES) as $k) {
			$F[$k] = null;
			if (!isset($this->roles[$k])) continue;
			$p = $this->paras[$this->roles[$k]];
			$F[$k] = ['pPr' => $this->cleanPPr($p), 'rPr' => $this->runProps($this->mainRun($p)), 'lab' => $this->runProps($this->firstRun($p)), 'x' => $this->info[$this->roles[$k]], 'raw' => $this->text($p)];
		}
		if (!$F['body']) $F['body'] = $this->styleFmt('(body text|paragraph|isi)') ?: ($this->styleFmt('normal') ?: ['pPr' => null, 'rPr' => null, 'lab' => null, 'x' => null, 'raw' => '']);
		$this->dropKids($F['body']['pPr'], ['numPr']);
		for ($l = 1; $l <= 3; $l++) if (!$F['h' . $l]) {
			$f = $this->styleFmt('heading ' . $l) ?: ($l > 1 ? $F['h' . ($l - 1)] : null);
			if (!$f) { $f = $F['body']; $f['rPr'] = $this->withFmt($f['rPr'], ['b' => true]); }
			$f['derived'] = true; $F['h' . $l] = $f;
		}
		foreach (['figcap' => 'tblcap', 'tblcap' => 'figcap'] as $a => $b) if (!$F[$a] && $F[$b]) $F[$a] = $F[$b];
		foreach (['figcap', 'tblcap'] as $a) if (!$F[$a]) { $c = $F['body']; $c['pPr'] = $this->setJc($c['pPr'], 'center'); $F[$a] = $c; }
		if (!$F['refhead']) $F['refhead'] = $F['h1'];
		if (!$F['ref']) $F['ref'] = $F['body'];
		// posisi keterangan di referensi
		$at = function ($role, $what) {
			if (!isset($this->roles[$role])) return [false, false];
			return [$this->neighbour($this->roles[$role], 'previousSibling', $what), $this->neighbour($this->roles[$role], 'nextSibling', $what)];
		};
		list($up, $down) = $at('tblcap', 'tbl'); $F['tblcapBelow'] = $up && !$down;
		list($up, $down) = $at('figcap', 'img'); $F['figcapAbove'] = $down && !$up;
		$F['table'] = $this->learnTable();
		$this->fmt = $F;
	}

	private function neighbour($i, $dir, $what) {
		$n = $this->paras[$i]->$dir; $k = 0;
		while ($n && $k < 3) {
			if ($n->nodeType === XML_ELEMENT_NODE) {
				if ($what === 'tbl' && $n->localName === 'tbl') return true;
				if ($what === 'img' && $this->q('.//w:drawing|.//w:pict', $n)) return true;
				if (trim($n->textContent) !== '') return false;
				$k++;
			}
			$n = $n->$dir;
		}
		return false;
	}

	private function learnTable() {
		$t = null;
		if (isset($this->roles['tblcap'])) foreach (['nextSibling', 'previousSibling'] as $d) {
			$x = $this->paras[$this->roles['tblcap']]->$d; $k = 0;
			while ($x && $k < 4) { if ($x->nodeType === XML_ELEMENT_NODE) { if ($x->localName === 'tbl') { $t = $x; break 2; } $k++; } $x = $x->$d; }
		}
		$f = ['tblPr' => null, 'head' => null, 'body0' => null, 'bodyN' => null, 'last' => null];
		if (!$t) return $f;
		$rows = $this->kids($t, 'tr'); $n = count($rows);
		$tp = $this->kid($t, 'tblPr');
		if ($tp) { $f['tblPr'] = $tp->cloneNode(true); $this->dropKids($f['tblPr'], ['tblpPr', 'tblOverlap', 'tblW', 'tblInd', 'tblLayout', 'tblCaption', 'tblDescription', 'tblPrChange']); }
		$cell = function ($tr, $c) {
			$tcs = $tr ? $this->kids($tr, 'tc') : []; if (!$tcs) return null;
			$tc = $tcs[min($c, count($tcs) - 1)];
			$p = $this->kid($tc, 'p'); if (!$p) return null;
			$tcPr = $this->kid($tc, 'tcPr'); $get = function ($k) use ($tcPr) { $e = $tcPr ? $this->kid($tcPr, $k) : null; return $e ? $e->cloneNode(true) : null; };
			$pPr = $this->cleanPPr($p); $this->dropKids($pPr, ['numPr']);
			return ['pPr' => $pPr, 'rPr' => $this->runProps($this->mainRun($p)), 'bor' => $get('tcBorders'), 'shd' => $get('shd')];
		};
		$mid = $n > 2 ? $rows[1] : ($rows[$n - 1] ?? null);
		$f['head'] = $cell($rows[0] ?? null, 0);
		$f['body0'] = $cell($mid, 0); $f['bodyN'] = $cell($mid, 1);
		if ($n > 2) $f['last'] = $cell($rows[$n - 1], 1);
		return $f;
	}

	private function styleFmt($re) {
		foreach ($this->styles as $id => $s) if (is_array($s) && $s['type'] === 'paragraph' && preg_match('/^' . $re . '$/i', $s['name'])) {
			$pPr = $this->el('pPr'); $pPr->appendChild($this->el('pStyle', ['val' => $id]));
			return ['pPr' => $pPr, 'rPr' => null, 'lab' => null, 'raw' => '', 'x' => ['text' => '', 'num' => !empty($s['num']), 'b' => !empty($s['b']), 'i' => !empty($s['i'])]];
		}
		return null;
	}

	private function cleanPPr($p) {
		$pPr = $this->kid($p, 'pPr');
		if (!$pPr) return null;
		$c = $pPr->cloneNode(true);
		$this->dropKids($c, ['sectPr', 'pPrChange', 'framePr', 'pageBreakBefore']);
		$this->dropKids($this->kid($c, 'rPr'), ['ins', 'del', 'moveFrom', 'moveTo', 'rPrChange']);
		return $c;
	}

	private function runProps($r) {
		$rPr = $r ? $this->kid($r, 'rPr') : null;
		if (!$rPr) return null;
		$c = $rPr->cloneNode(true);
		$this->dropKids($c, ['vertAlign', 'highlight', 'rPrChange', 'lang', 'noProof']);
		if (preg_match('/hyperlink/i', $this->val($c, 'rStyle'))) $this->dropKids($c, ['rStyle']);
		return $c;
	}

	/* ================================================================== menyusun hasil */

	/**
	 * @param array $meta title, abstract, abstracts[id|en], keywords, keywordsBy[id|en], titles[id|en], authors[name,family,given,aff,corr,email], affs,
	 *                    volume, number, year, pages, doi, received, accepted, published (Y-m-d), journal
	 * @return array ['stats','filled','warnings']
	 */
	public function build($refPath, $msPath, array $meta, $outPath, array $override = []) {
		if (!@copy($refPath, $outPath)) throw new Exception('Could not write the result file.');
		$this->open($outPath, $override);
		$this->ms = new DocxLayoutPackage($msPath, 'manuscript');
		$this->msStyles = $this->readStyles($this->ms);
		$this->meta = $meta;
		$tokens = (bool) $this->tokens();
		$start = $this->roles['h1'] ?? null;
		foreach ($this->info as $i => $x) if (preg_match('/\{\{\s*content\s*\}\}/i', $x['text'])) { $start = $i; break; }
		if ($start === null) throw new Exception('The start of the article body was not found in the reference file. Open "Check" on the reference and choose Heading 1, or put {{content}} where the article body should start.');
		$this->learn();

		$body = $this->kid($this->doc->documentElement, 'body');
		$sect = $this->bodySect($start)->cloneNode(true);
		list($this->fullW, $this->colW, $cols) = $this->widths($sect);

		// bagian depan dipertahankan; isi artikel lama dibuang
		$oldTitle = isset($this->roles['title']) ? $this->info[$this->roles['title']]['text'] : '';
		$top = $this->paras[$start]; while (!$top->parentNode->isSameNode($body)) $top = $top->parentNode;
		while ($top) { $nx = $top->nextSibling; $body->removeChild($top); $top = $nx; }

		if (!$tokens) $this->fillFront($start);
		$this->fillRunning($oldTitle, $tokens);
		$this->assemble($body, $this->manuscript(), $sect, $cols);
		$this->pageStart($body);
		$this->finish();
		$this->ms->zip->close();
		if ($this->ref->zip->close() !== true) throw new Exception('Could not write the result file.');
		return ['stats' => $this->stats, 'filled' => array_values(array_unique($this->filled)), 'warnings' => array_values(array_unique($this->warnings))];
	}

	/** sectPr yang berlaku di awal isi artikel */
	private function bodySect($from = null) {
		if ($from === null) $from = $this->roles['h1'] ?? 0;
		foreach ($this->paras as $i => $p) if ($i >= $from && ($s = $this->q('./w:pPr/w:sectPr', $p))) return $s[0];
		$s = $this->q('/w:document/w:body/w:sectPr', $this->doc);
		if ($s) return $s[count($s) - 1];
		$e = $this->el('sectPr'); $e->appendChild($this->el('pgSz', ['w' => 11906, 'h' => 16838])); $e->appendChild($this->el('pgMar', ['top' => 1440, 'right' => 1440, 'bottom' => 1440, 'left' => 1440, 'header' => 708, 'footer' => 708, 'gutter' => 0]));
		return $e;
	}

	/** @return array [lebar teks, lebar kolom, jumlah kolom] dalam twip */
	private function widths($s) {
		$sz = $this->kid($s, 'pgSz'); $m = $this->kid($s, 'pgMar'); $c = $this->kid($s, 'cols');
		$full = ($sz ? (int) $this->at($sz, 'w') : 11906) - ($m ? (int) $this->at($m, 'left') + (int) $this->at($m, 'right') + (int) $this->at($m, 'gutter') : 2880);
		if ($full < 1500) $full = 9000;
		$n = $c ? max(1, (int) $this->at($c, 'num')) : 1;
		if ($n < 2) return [$full, $full, 1];
		$defs = $this->kids($c, 'col');
		if ($defs && (int) $this->at($defs[0], 'w')) return [$full, (int) $this->at($defs[0], 'w'), $n];
		$sp = $this->at($c, 'space'); $sp = $sp === '' ? 720 : (int) $sp;
		return [$full, (int) (($full - $sp * ($n - 1)) / $n), $n];
	}

	/* ------------------------------------------------------------------ bagian depan dari metadata */

	private function missing($name) {
		$this->warnings[] = 'Not available in OJS for this article: ' . $name . '. It is marked yellow in the file: fill it in by hand.';
		return [['t' => '[' . $name . ']', 'hl' => true]];
	}

	/** HTML sederhana dari metadata -> potongan teks berformat */
	private function segs($html) {
		$html = (string) $html;
		if (trim($html) === '') return [];
		$d = new DOMDocument(); $prev = libxml_use_internal_errors(true);
		$d->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_NONET);
		libxml_clear_errors(); libxml_use_internal_errors($prev);
		$out = [];
		$walk = function ($n, $f) use (&$walk, &$out) {
			foreach ($n->childNodes as $c) {
				if ($c->nodeType === XML_TEXT_NODE) { $t = preg_replace('/[\s\x{00A0}]+/u', ' ', $c->nodeValue); if ($t !== '') $out[] = ['t' => $t] + $f; continue; }
				if ($c->nodeType !== XML_ELEMENT_NODE) continue;
				$g = $f; $k = strtolower($c->nodeName);
				if ($k === 'script' || $k === 'style') continue;
				if ($k === 'i' || $k === 'em') $g['i'] = true;
				elseif ($k === 'b' || $k === 'strong') $g['b'] = true;
				elseif ($k === 'sup' || $k === 'sub') $g[$k] = true;
				elseif (($k === 'p' || $k === 'br' || $k === 'li') && $out) $out[] = ['t' => ' '];
				$walk($c, $g);
			}
		};
		foreach ($d->getElementsByTagName('body') as $b) $walk($b, []);
		$res = []; $sp = true;   // rapikan spasi ganda di sambungan
		foreach ($out as $s) { if ($sp) $s['t'] = ltrim($s['t'], ' '); if ($s['t'] === '') continue; $sp = substr($s['t'], -1) === ' '; $res[] = $s; }
		if ($res) { $l = count($res) - 1; $res[$l]['t'] = rtrim($res[$l]['t']); }
		return $res;
	}
	private function plain($html) { return $this->norm(implode('', array_column($this->segs($html), 't'))); }

	private function authorSegs($raw, $hasSup, $letters) {
		$m = $this->meta; $out = []; $n = count($m['authors'] ?? []);
		if (!$n) return $this->missing('authors');
		$marks = $hasSup || count($m['affs'] ?? []) > 1; $star = $raw === '' || strpos($raw, '*') !== false;
		$and = preg_match('/,?\s+(?:and|dan|&)\s+/u', $raw, $am) ? $am[0] : ', ';
		if ($n > 2 && $and[0] !== ',' && strpos($raw, ',') === false) $and = ', ' . ltrim($and);
		foreach ($m['authors'] as $i => $a) {
			if ($i) $out[] = ['t' => $i === $n - 1 ? $and : ', '];
			$out[] = ['t' => $a['name']];
			$mk = $marks && $a['aff'] ? ($letters ? chr(96 + min(26, $a['aff'])) : (string) $a['aff']) : '';
			if ($star && !empty($a['corr'])) $mk .= ($mk !== '' ? ',' : '') . '*';
			if ($mk !== '') $out[] = ['t' => $mk, 'sup' => true];
		}
		return $out;
	}

	private function corrMail() {
		$mail = '';
		foreach ($this->meta['authors'] ?? [] as $a) { if (!empty($a['corr']) && $a['email'] !== '') return $a['email']; if ($mail === '') $mail = $a['email']; }
		return $mail;
	}

	private function fillFront($end) {
		$m = $this->meta; $R = array_filter($this->roles, function ($i) use ($end) { return $i < $end; });
		// blok abstrak & kata kunci per bahasa dikenali sebelum isinya diganti
		$blocks = $this->abstractBlocks($end);
		$stop = array_flip($R);
		foreach ($blocks as $b) foreach (['head', 'text', 'kw'] as $k) if ($b[$k] !== null) $stop[$b[$k]] = $k;

		if (isset($R['title'])) {
			$i = $R['title']; $x = $this->info[$i];
			$t = $this->segs($m['title'] ?? '');
			if ($this->isUpper($x['text'])) foreach ($t as $k => $s) $t[$k]['t'] = mb_strtoupper($s['t']);
			$this->setText($this->paras[$i], $t ?: $this->missing('title')); $this->filled[] = 'title';
			for ($j = $i + 1; $j < $end && !isset($stop[$j]); $j++) { if ($this->info[$j]['text'] === '') continue; if ($this->info[$j]['sz'] !== $x['sz'] || $this->info[$j]['style'] !== $x['style']) break; $this->blank($j); }
		} else $this->warnings[] = 'The title position was not recognised in the reference. Set it with "Check", or type the title by hand.';

		$letters = false; $marks = false;
		if (isset($R['authors'])) {
			$i = $R['authors']; $p = $this->paras[$i]; $sup = '';
			foreach ($this->q('.//w:r[w:rPr/w:vertAlign[@w:val="superscript"]]', $p) as $s) $sup .= $s->textContent;
			$marks = trim($sup, " *,") !== ''; $letters = (bool) preg_match('/^[^0-9]*[a-z]/', $sup);
			$this->setText($p, $this->authorSegs($this->text($p), $marks, $letters)); $this->filled[] = 'authors';
			for ($j = $i + 1; $j < $end && !isset($stop[$j]); $j++) { if ($this->info[$j]['text'] === '') continue; if ($this->isMetaLine($this->info[$j]['text'])) break; $this->blank($j); }
		} else $this->warnings[] = 'The author line was not recognised in the reference. Set it with "Check", or type the authors by hand.';

		if (isset($R['affiliation'])) {
			$i = $R['affiliation']; $p = $this->paras[$i];
			for ($j = $i + 1; $j < $end && !isset($stop[$j]); $j++) { if ($this->info[$j]['text'] === '') continue; if ($this->isMetaLine($this->info[$j]['text']) || !$this->paras[$j]->parentNode->isSameNode($p->parentNode)) break; $this->blank($j); }
			$affs = $m['affs'] ?? []; $marks = $marks || count($affs) > 1;
			if (!$affs) $this->setText($p, $this->missing('affiliation'));
			else {
				foreach ($this->repeat($p, count($affs)) as $k => $q) {
					$s = $marks ? [['t' => $letters ? chr(97 + min(25, $k)) : (string) ($k + 1), 'sup' => true]] : [];
					$s[] = ['t' => $affs[$k]]; $this->setText($q, $s);
				}
				$this->filled[] = 'affiliations';
			}
		}
		if (isset($R['email'])) {
			$p = $this->paras[$R['email']]; $mail = $this->corrMail(); $t = $this->text($p);
			if (preg_match_all('/[\w.+-]+@[\w.-]+\w/u', $t, $mm, PREG_OFFSET_CAPTURE)) {
				$last = end($mm[0]); $a = $this->chars($t, $mm[0][0][1]); $b = $this->chars($t, $last[1]) + mb_strlen($last[0]);
				$this->subst($p, $a, $b - $a, $mail !== '' ? [['t' => $mail]] : $this->missing('corresponding e-mail')); $this->filled[] = 'corresponding e-mail';
				$pre = trim(mb_substr($t, 0, $a));
				if ($pre !== '' && !preg_match('/^[*\W\d]*(?:(?:corresponding(?:\s+author)?|e-?mail|email|surel|korespondensi|penulis)[\s:.,()*-]*)+$/iu', $pre)) $this->warnings[] = 'Check the line with the e-mail address: the text before it was kept from the reference.';
			}
		}
		foreach ($blocks as $b) $this->fillAbstract($b);
		if (!$blocks) $this->warnings[] = 'No abstract was recognised in the reference, so the abstract was not filled in.';
		$this->fillLines($end);
	}

	/** gandakan paragraf sehingga ada $n buah; @return array paragraf berurutan */
	private function repeat($p, $n) {
		$tpl = $p->cloneNode(true); $out = [$p]; $at = $p;
		for ($k = 1; $k < $n; $k++) { $q = $tpl->cloneNode(true); $at->parentNode->insertBefore($q, $at->nextSibling); $out[] = $at = $q; }
		return $out;
	}

	private function abstractBlocks($end) {
		$out = []; $I = $this->info; $cur = null;
		$lang = function ($w) { return preg_match('/abstrak|ringkasan|kunci/iu', $w) ? 'id' : 'en'; };
		$new = ['lang' => '', 'head' => null, 'text' => null, 'more' => [], 'kw' => null, 'kwMore' => []];
		$ov = $this->roles['abstract'] ?? null;
		for ($i = 0; $i < $end; $i++) {
			$t = $I[$i]['text']; if ($t === '') continue;
			if (($m = $this->isAbs($t)) && !($cur && $cur['text'] === null && $m[2] === '')) {
				if ($cur) $out[] = $cur;
				$cur = ['lang' => $lang($m[1]), 'head' => $i, 'text' => mb_strlen($t) - mb_strlen($m[0]) > 40 ? $i : null] + $new;
				continue;
			}
			if (!$cur && $i === $ov) { $cur = ['text' => $i] + $new; continue; }
			if (preg_match(self::KWHEAD, $t)) {
				$kw = ['kw' => $i, 'kwMore' => $this->kwRest($i, $end)];
				if ($cur && $cur['kw'] === null) $cur = $kw + $cur; else $out[] = $kw + ['lang' => $lang($t)] + $new;
				continue;
			}
			if ($cur && $cur['kw'] === null && mb_strlen($t) > 60 && !$this->isMetaLine($t)) { if ($cur['text'] === null) $cur['text'] = $i; else $cur['more'][] = $i; }
		}
		if ($cur) $out[] = $cur;
		return $out;
	}

	/** "Keywords:" sendirian: kata kuncinya di paragraf berikut */
	private function kwRest($i, $end) {
		$t = $this->info[$i]['text']; preg_match(self::KWHEAD, $t, $m);
		if (mb_strlen(trim($t)) > mb_strlen(trim($m[0])) + 1) return [];
		$r = [];
		for ($j = $i + 1; $j < $end && count($r) < 10; $j++) {
			$x = $this->info[$j]['text'];
			if ($x === '') { if ($r) break; continue; }
			if (mb_strlen($x) > 200 || $this->isMetaLine($x) || $this->isAbs($x) || !$this->paras[$j]->parentNode->isSameNode($this->paras[$i]->parentNode)) break;
			$r[] = $j;
		}
		return $r;
	}

	private function fillAbstract(array $b) {
		$m = $this->meta; $L = $b['lang']; $name = $L === 'id' ? 'Indonesian ' : ($L === 'en' ? 'English ' : '');
		if ($L !== '' && !empty($m['abstracts'])) { $abs = $m['abstracts'][$L] ?? ''; $kws = $m['keywordsBy'][$L] ?? []; }   // bahasa itu belum diisi di OJS: ditandai
		else { $abs = $m['abstract'] ?? ''; $kws = $m['keywords'] ?? []; }
		if ($b['text'] !== null) {
			$p = $this->paras[$b['text']]; $t = $this->text($p); $from = 0;
			if ($b['head'] === $b['text'] && preg_match(self::ABSHEAD, $t, $mm)) $from = mb_strlen($mm[0]);
			$s = $this->segs($abs);
			if ($s && preg_match('/^(?:abstract|abstrak)\s*[:.]?\s+(?=\p{Lu})/iu', $s[0]['t'], $am)) $s[0]['t'] = mb_substr($s[0]['t'], mb_strlen($am[0]));
			$this->subst($p, $from, mb_strlen($t) - $from, $s ?: $this->missing($name . 'abstract'));
			foreach ($b['more'] as $j) $this->blank($j);
			if ($s) $this->filled[] = $name . 'abstract';
		}
		if ($b['kw'] === null) return;
		$p = $this->paras[$b['kw']]; $t = $this->text($p); preg_match(self::KWHEAD, $t, $mm); $from = mb_strlen($mm[0]);
		$miss = $kws ? null : $this->missing($name . 'keywords');
		if ($kws) $this->filled[] = $name . 'keywords';
		$sep = function ($s) { return strpos($s, ';') !== false ? '; ' : ', '; };
		if (!$b['kwMore']) { $this->subst($p, $from, mb_strlen($t) - $from, $miss ?: [['t' => ($from && !preg_match('/\s$/u', $mm[0]) ? ' ' : '') . implode($sep(mb_substr($t, $from)), $kws)]]); return; }
		$q = $this->paras[$b['kwMore'][0]];
		if ($miss || count($b['kwMore']) < 2) $this->setText($q, $miss ?: [['t' => implode($sep($this->text($q)), $kws)]]);
		else foreach ($this->repeat($q, count($kws)) as $k => $c) $this->setText($c, [['t' => $kws[$k]]]);   // satu kata kunci per baris
		foreach (array_slice($b['kwMore'], 1) as $j) $this->blank($j);
	}

	/** tanggal dan cara sitasi di bagian depan */
	private function fillLines($end) {
		$next = false;
		for ($i = 0; $i < $end; $i++) {
			$p = $this->paras[$i]; if (!$p->parentNode) continue;
			$t = $this->text($p); if (trim($t) === '') continue;
			$this->dates($p);
			if ($next) { $this->setText($p, $this->citation()); $next = false; $this->filled[] = 'how to cite'; continue; }
			if (!preg_match('/^\s*(?:how\s+to\s+cite|cite\s+(?:this|as)|to\s+cite|cara\s+(?:sitasi|mengutip)|sitasi)[^:.]*[:.]?\s*/iu', $t, $mm)) continue;
			if (mb_strlen(trim($t)) > mb_strlen(trim($mm[0])) + 15) { $this->subst($p, mb_strlen($mm[0]), mb_strlen($t) - mb_strlen($mm[0]), $this->citation()); $this->filled[] = 'how to cite'; }
			else $next = true;
		}
	}

	private function dates($p) {
		$M = self::MONTHS;
		$D = '(?:\d{1,2}(?:st|nd|rd|th)?\s+' . $M . '\.?,?\s+\d{4}|' . $M . '\.?\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}|' . $M . '\.?\s+\d{4}|\d{4}-\d{2}-\d{2}|\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4})';
		foreach (['received' => 'received|submitted|diterima|dikirim|masuk', 'revised' => 'revised|received\s+in\s+revised\s+form|direvisi|revisi', 'accepted' => 'accepted|disetujui', 'published' => 'published(?:\s+online)?|available(?:\s+online)?|diterbitkan|terbit|publikasi'] as $k => $w) {
			$t = $this->text($p);
			if (!preg_match('/(?<!\p{L})(?:' . $w . ')(?:\s+(?:on|date|tanggal))?\s*[:,]?\s*(' . $D . ')/iu', $t, $mm, PREG_OFFSET_CAPTURE)) continue;
			$val = (string) ($this->meta[$k] ?? ''); $old = $mm[1][0];
			$this->subst($p, $this->chars($t, $mm[1][1]), mb_strlen($old), $val !== '' ? [['t' => $this->likeDate($val, $old)]] : $this->missing($k . ' date'));
			if ($val !== '') $this->filled[] = $k . ' date';
		}
	}

	private function likeDate($iso, $like) {
		$t = strtotime($iso); if (!$t) return $iso;
		if (preg_match('/^\d{4}-/', $like)) return date('Y-m-d', $t);
		if (preg_match('/^\d{1,2}([\/.-])\d/', $like, $m)) return date('d', $t) . $m[1] . date('m', $t) . $m[1] . date('Y', $t);
		$id = preg_match('/januari|februari|maret|\bmei\b|juni|juli|agustus|oktober|desember/iu', $like);
		$mon = $id ? self::MONTHS_ID[(int) date('n', $t) - 1] : (preg_match('/(?:^|\s)(?:Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sept?|Oct|Nov|Dec)\b/', $like) ? date('M', $t) : date('F', $t));
		if (preg_match('/^\d/', $like)) return date('j', $t) . ' ' . $mon . (strpos($like, ',') !== false ? ', ' : ' ') . date('Y', $t);
		return preg_match('/\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}/', $like) ? $mon . ' ' . date('j', $t) . ', ' . date('Y', $t) : $mon . ' ' . date('Y', $t);
	}

	private function pages() { return preg_replace('/\s*[-–—]+\s*/u', '–', trim((string) ($this->meta['pages'] ?? ''))); }

	private function citation() {
		$m = $this->meta; $a = [];
		foreach ($m['authors'] ?? [] as $x) {
			$ini = [];
			if ($x['family'] !== $x['given']) foreach (preg_split('/[\s-]+/u', trim($x['given'])) as $g) if ($g !== '') $ini[] = mb_strtoupper(mb_substr($g, 0, 1)) . '.';
			$a[] = $x['family'] . ($ini ? ', ' . implode(' ', $ini) : '');
		}
		$n = count($a); $who = $n > 1 ? implode(', ', array_slice($a, 0, -1)) . ', & ' . $a[$n - 1] : ($a[0] ?? '');
		$s = [['t' => $who . ' (' . (($m['year'] ?? '') ?: 'n.d.') . '). ']];
		foreach ($this->segs($m['title'] ?? '') as $x) $s[] = $x;
		$s[] = ['t' => '. '];
		$s[] = ['t' => ($m['journal'] ?? '') . (!empty($m['volume']) ? ', ' . $m['volume'] : ''), 'i' => true];
		$s[] = ['t' => (!empty($m['number']) ? '(' . $m['number'] . ')' : '') . ($this->pages() !== '' ? ', ' . $this->pages() : '') . '.' . (!empty($m['doi']) ? ' https://doi.org/' . $m['doi'] : '')];
		return $s;
	}

	/* ------------------------------------------------------------------ nomor terbitan, DOI, judul berjalan (bagian depan + header/footer) */

	private function fillRunning($oldTitle, $tokens) {
		$parts = [self::DOCPART];
		foreach ($this->ref->rels(self::DOCPART) as $r) if (in_array($r['type'], ['header', 'footer'], true)) $parts[] = DocxLayoutPackage::resolve($r['target']);
		foreach (array_unique($parts) as $part) {
			$d = $this->ref->xml($part); if (!$d) continue;
			if ($part !== self::DOCPART) foreach ($this->q('//mc:Fallback', $d) as $f) $f->parentNode->removeChild($f);
			foreach ($this->q('//w:p', $d) as $p) {
				if ($tokens) $this->tokenPara($p); else $this->runningPara($p, $part === self::DOCPART ? '' : $oldTitle);
			}
			if (!$tokens) $this->fixLinks($part, $d);
		}
	}

	private function runningPara($p, $oldTitle) {
		$m = $this->meta; $t = $this->text($p); $doi = (string) ($m['doi'] ?? '');
		if (trim($t) === '' || ($doi !== '' && strpos($t, $doi) !== false)) return;    // termasuk baris "How to cite" yang baru diisi
		if (preg_match('/^\s*(?:how\s+to\s+cite|cite\s+(?:this|as)|cara\s+sitasi)/iu', $t)) return;
		$do = function ($re, $val, $name) use ($p) {
			$t = $this->text($p);
			if (!preg_match($re, $t, $mm, PREG_OFFSET_CAPTURE)) return;
			$this->subst($p, $this->chars($t, $mm[1][1]), mb_strlen($mm[1][0]), $val !== '' ? [['t' => $val]] : $this->missing($name));
			if ($val !== '') $this->filled[] = $name;
		};
		$do('#(10\.\d{4,9}/[^\s,;]+)#u', $doi, 'DOI');
		if ($oldTitle !== '') {
			$pos = mb_stripos($this->text($p), $oldTitle);
			if ($pos !== false) { $this->subst($p, $pos, mb_strlen($oldTitle), $this->segs($m['title'] ?? '')); $this->filled[] = 'running title'; }
			if (!empty($m['authors'])) $do('/(\p{Lu}[\p{L}\'’-]+)(?=,?\s+(?:et\s+al|dkk))/u', $m['authors'][0]['family'], 'running author');
		}
		$t = $this->text($p);
		$named = preg_match('/\bvol(?:ume)?\b\.?\s*(?:\d+|[IVXL]+\b|x+\b)/iu', $t);
		if (!$named && !(preg_match('/\b\d{1,3}\s*\(\s*\d{1,2}\s*\)/u', $t) && preg_match('/\b(?:19|20)\d\d\b/', $t))) return;
		// halaman dulu, selagi nomor lain belum berubah; ISSN dan rentang tahun tidak disentuh
		$do('/(?<![\d-])((?!(?:19|20)\d\d\s*[-–]\s*(?:19|20)\d\d)(?!\d{4}\s*-\s*\d{3}[\dXx]\b)\d{1,5}\s*[-–—]\s*\d{1,5})(?![\d-])/u', $this->pages(), 'page range');
		$mon = '/(?<!\p{L})(' . self::MONTHS . ')\.?,?\s+(?:19|20)\d\d/u';
		if (preg_match($mon, $t, $mm)) $do($mon, !empty($m['published']) ? preg_replace('/\s+\d{4}$/', '', $this->likeDate($m['published'], $mm[1] . ' 2020')) : '', 'issue month');
		if ($named) $do('/\bvol(?:ume)?\b\.?\s*(\d+|[IVXL]+\b|x+\b)/iu', (string) ($m['volume'] ?? ''), 'volume');
		$do('/\b(?:no|number|issue|nomor)\b\.?\s*(\d+|x+\b)/iu', (string) ($m['number'] ?? ''), 'issue number');
		$do('/\b\d{1,3}\s*\(\s*(\d{1,2})\s*\)/u', (string) ($m['number'] ?? ''), 'issue number');
		if (!$named) $do('/\b(\d{1,3})\s*\((?:\s*\d{1,2}\s*|\[issue number\])\)/u', (string) ($m['volume'] ?? ''), 'volume');
		$do('/(?<![\d-])((?:19|20)\d\d)(?!\d|\s*-\s*\d{3})/u', (string) ($m['year'] ?? ''), 'year');
	}

	/** tautan DOI lama diganti ke DOI artikel ini (atau dilepas bila DOI belum ada) */
	private function fixLinks($part, $d) {
		$rels = $this->ref->rels($part); $doi = (string) ($this->meta['doi'] ?? '');
		foreach ($this->q('//w:hyperlink[@r:id]', $d) as $h) {
			$r = $rels[$h->getAttributeNS(self::R, 'id')] ?? null; if (!$r) continue;
			if (preg_match('#doi\.org/10\.|crossmark#i', $r['target'])) $new = $doi !== '' ? 'https://doi.org/' . $doi : '';
			elseif (stripos($r['target'], 'mailto:') === 0) $new = preg_match('/[\w.+-]+@[\w.-]+\w/u', $h->textContent, $mm) ? 'mailto:' . $mm[0] : '';
			else continue;
			if ($new !== '') { if ($new !== $r['target']) $h->setAttributeNS(self::R, 'r:id', $this->ref->addRel($part, 'hyperlink', $new, true)); continue; }
			while ($h->firstChild) $h->parentNode->insertBefore($h->firstChild, $h);
			$h->parentNode->removeChild($h);
		}
	}

	/* ------------------------------------------------------------------ penanda {{...}} */

	private function tokenPara($p) {
		$m = $this->meta;
		for ($g = 0; $g < 30; $g++) {
			$t = $this->text($p);
			if (!preg_match('/\{\{\s*([a-z_]+)\s*\}\}/i', $t, $mm, PREG_OFFSET_CAPTURE)) return;
			$k = strtolower($mm[1][0]); $L = preg_match('/_(id|en)$/', $k, $lm) ? $lm[1] : ''; $b = $L !== '' ? substr($k, 0, -3) : $k;
			$at = $this->chars($t, $mm[0][1]); $len = mb_strlen($mm[0][0]);
			$affs = $m['affs'] ?? [];
			if ($b === 'affiliations' && $affs) {
				foreach ($this->repeat($p, count($affs)) as $i => $q) $this->subst($q, $at, $len, count($affs) > 1 ? [['t' => (string) ($i + 1), 'sup' => true], ['t' => $affs[$i]]] : [['t' => $affs[$i]]]);
				$this->filled[] = $b; return;
			}
			$fam = $m['authors'][0]['family'] ?? ''; $n = count($m['authors'] ?? []); $v = null;
			switch ($b) {
				case 'title': $v = $this->segs($L !== '' ? ($m['titles'][$L] ?? '') : ($m['title'] ?? '')); break;
				case 'abstract': $v = $this->segs($L !== '' ? ($m['abstracts'][$L] ?? '') : ($m['abstract'] ?? '')); break;
				case 'keywords': $v = [['t' => implode('; ', $L !== '' ? ($m['keywordsBy'][$L] ?? []) : ($m['keywords'] ?? []))]]; break;
				case 'authors': $v = $n ? $this->authorSegs('', count($affs) > 1, false) : []; break;
				case 'affiliations': $v = []; break;
				case 'email': $v = [['t' => $this->corrMail()]]; break;
				case 'pages': $v = [['t' => $this->pages()]]; break;
				case 'first_page': $v = [['t' => preg_match('/^\s*(\d+)/', (string) ($m['pages'] ?? ''), $pm) ? $pm[1] : '']]; break;
				case 'short_authors': $v = [['t' => $n > 2 ? $fam . ' et al.' : ($n === 2 ? $fam . ' & ' . $m['authors'][1]['family'] : $fam)]]; break;
				case 'citation': $v = $this->citation(); break;
				case 'received': case 'accepted': case 'published': $v = [['t' => !empty($m[$b]) ? date('j F Y', strtotime($m[$b])) : '']]; break;
				case 'volume': case 'number': case 'year': case 'doi': case 'journal': $v = [['t' => (string) ($m[$b] ?? '')]]; break;
			}
			if ($v === null) { $this->warnings[] = 'Unknown placeholder in the reference: ' . $k; $v = [['t' => '[' . $k . ']', 'hl' => true]]; }
			elseif (implode('', array_column($v, 't')) === '') $v = $this->missing(str_replace('_', ' ', $b) . ($L ? ' (' . $L . ')' : ''));
			else $this->filled[] = str_replace('_', ' ', $b);
			$this->subst($p, $at, $len, $v);
		}
	}

	/* ================================================================== membaca naskah */

	private function manuscript() {
		$body = $this->kid($this->ms->xml(self::DOCPART)->documentElement, 'body');
		if ($this->q('.//w:ins|.//w:del|.//w:moveFrom', $body)) $this->warnings[] = 'The manuscript still has tracked changes. They were treated as accepted; check that this is what you want.';
		if ($this->q('.//w:commentReference', $body)) $this->warnings[] = 'Comments in the manuscript were left out.';
		$B = [];
		foreach ($this->blocks($body) as $n) $B[] = $n->localName === 'tbl' ? ['k' => 'tbl', 'n' => $n, 'text' => '', 'lvl' => 0, 'img' => 0] : $this->msPara($n);

		// awal isi: "Introduction/Pendahuluan", atau heading pertama sesudah abstrak/kata kunci
		$start = null; $after = 0;
		foreach ($B as $i => $b) {
			if ($b['k'] !== 'p') continue;
			if (preg_match(self::INTRO, $b['text'])) { $start = $i; break; }
			if (preg_match(self::KWHEAD, $b['text']) || (preg_match(self::ABSHEAD, $b['text']) && mb_strlen($b['text']) < 20)) $after = $i + 1;
		}
		if ($start === null) {
			for ($i = $after; $i < count($B); $i++) if ($B[$i]['lvl'] > 0 && !preg_match(self::ABSHEAD, $B[$i]['text'])) { $start = $i; break; }
			if ($start === null) $start = $after;
			$this->warnings[] = 'No "Introduction" or "Pendahuluan" heading in the manuscript. The body was taken from: "' . mb_substr($B[$start]['text'] ?? '', 0, 60) . '". Check the beginning of the article.';
		}
		$shift = !empty($B[$start]['lvl']) ? $B[$start]['lvl'] - 1 : 0;
		$B = array_values(array_filter(array_slice($B, $start), function ($b) { return $b['k'] === 'tbl' || $b['text'] !== '' || $b['img'] || $b['math'] || $b['lost']; }));
		return $this->compose($B, $shift);
	}

	private function msPara($p) {
		$tok = $this->tokensOf($p);
		$text = ''; $img = 0; $math = false; $lost = false; $allB = true; $allI = true; $any = false;
		$scan = function ($ts) use (&$scan, &$text, &$img, &$math, &$lost, &$allB, &$allI, &$any) {
			foreach ($ts as $t) {
				if ($t['k'] === 't') { $text .= $t['t']; if (trim($t['t']) !== '') { $any = true; if (empty($t['f']['b'])) $allB = false; if (empty($t['f']['i'])) $allI = false; } }
				elseif ($t['k'] === 'tab' || $t['k'] === 'br') $text .= ' ';
				elseif ($t['k'] === 'img') $img++;
				elseif ($t['k'] === 'math') $math = true;
				elseif ($t['k'] === 'lost') $lost = true;
				elseif ($t['k'] === 'link') $scan($t['c']);
			}
		};
		$scan($tok);
		$pPr = $this->kid($p, 'pPr'); $sid = $this->val($pPr, 'pStyle');
		$st = $this->msStyles[$sid !== '' ? $sid : ($this->msStyles['_default'] ?? '')] ?? [];
		$num = $pPr ? $this->kid($pPr, 'numPr') : null;
		$nid = $num && $this->kid($num, 'numId') ? $this->val($num, 'numId') : ($st['num'] ?? '');
		if ($nid === '0') $nid = '';
		$ilvl = $num && $this->kid($num, 'ilvl') ? (int) $this->val($num, 'ilvl') : ($st['ilvl'] ?? 0);
		$ol = $this->val($pPr, 'outlineLvl');
		$lvl = $ol !== '' ? (int) $ol + 1 : ($st['lvl'] ?? 0);
		$t = $this->norm($text); $guess = '';
		if ($lvl > 9 || $t === '' || mb_strlen($t) > 200) $lvl = 0;
		if (!$lvl && $t !== '' && !$img && !$math) {
			$c = rtrim($t, ' :');
			if (preg_match('/^(?:(?:\d+|[IVX]+|[A-Z])[.)]?\s+)?' . DocxToJats::BACK_TITLES . '$/iu', $c)) $lvl = 1;
			elseif (preg_match('/^(\d+(?:\.\d+){0,2})\.?\s+(\p{Lu}.*)$/u', $c, $m) && mb_strlen($c) < 120 && count(preg_split('/\s+/u', $m[2])) <= 14 && !preg_match('/[.;,]$/u', $c) && (int) $m[1] <= 30) { $lvl = substr_count($m[1], '.') + 1; $guess = $c; }
			elseif (($allB || $allI) && $any && mb_strlen($c) < 90 && !preg_match('/[.;,]$/u', $c) && preg_match('/^\p{Lu}/u', $c) && !preg_match(self::FIGCAP, $c) && !preg_match(self::TBLCAP, $c)) { $lvl = $allB && $this->isUpper($c) ? 1 : ($allB ? 2 : 3); $guess = $c; }
		}
		return ['k' => 'p', 'tok' => $tok, 'text' => $t, 'raw' => $text, 'img' => $img, 'math' => $math, 'lost' => $lost, 'lvl' => $lvl, 'guess' => $guess, 'num' => $nid, 'ilvl' => $ilvl, 'cap' => (bool) preg_match('/caption|keterangan/i', $st['name'] ?? '')];
	}

	/** paragraf dan tabel langsung di dalam elemen, termasuk yang dibungkus content control */
	private function blocks($el) {
		$out = [];
		foreach ($el->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE || $c->namespaceURI !== self::W) continue;
			$n = $c->localName;
			if ($n === 'p' || $n === 'tbl') $out[] = $c;
			elseif ($n === 'sdt') { $s = $this->kid($c, 'sdtContent'); if ($s) $out = array_merge($out, $this->blocks($s)); }
			elseif ($n === 'customXml' || $n === 'ins' || $n === 'moveTo') $out = array_merge($out, $this->blocks($c));
		}
		return $out;
	}

	/** isi paragraf naskah -> potongan: teks, gambar, rumus, tautan, catatan kaki */
	private function tokensOf($node) {
		$out = [];
		foreach ($node->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE) continue;
			$n = $c->localName;
			if ($c->namespaceURI === self::M) {
				if ($n === 'oMath') $out[] = ['k' => 'math', 'n' => $c];
				elseif ($n === 'oMathPara') foreach ($c->childNodes as $o) if ($o->nodeType === XML_ELEMENT_NODE && $o->localName === 'oMath') $out[] = ['k' => 'math', 'n' => $o];
				continue;
			}
			if ($n === 'AlternateContent') { if ($ch = $this->choice($c)) $out = array_merge($out, $this->tokensOf($ch)); continue; }
			if ($c->namespaceURI !== self::W) continue;
			if ($n === 'r') $out = array_merge($out, $this->runTokens($c));
			elseif ($n === 'hyperlink') {
				$k = $this->tokensOf($c); $rels = $this->ms->rels(self::DOCPART); $r = $rels[$c->getAttributeNS(self::R, 'id')] ?? null;
				if ($r && $r['ext'] && preg_match('#^(?:https?|mailto):#i', $r['target'])) $out[] = ['k' => 'link', 'url' => $r['target'], 'c' => $k]; else $out = array_merge($out, $k);
			}
			elseif ($n === 'sdt') { $s = $this->kid($c, 'sdtContent'); if ($s) $out = array_merge($out, $this->tokensOf($s)); }
			elseif (in_array($n, ['ins', 'moveTo', 'fldSimple', 'smartTag', 'customXml', 'dir', 'bdo'], true)) $out = array_merge($out, $this->tokensOf($c));
		}
		return $out;
	}

	private function choice($ac) { foreach ($ac->childNodes as $a) if ($a->nodeType === XML_ELEMENT_NODE && $a->localName === 'Choice') return $a; return null; }

	private function runTokens($r) {
		$f = []; $rPr = $this->kid($r, 'rPr'); $out = [];
		if ($rPr) {
			$e = $this->kid($rPr, 'vanish'); if ($e && $this->on($e)) return [];
			$rs = $this->msStyles[$this->val($rPr, 'rStyle')] ?? [];
			foreach (['b', 'i'] as $k) { if (is_array($rs) && !empty($rs[$k])) $f[$k] = true; $e = $this->kid($rPr, $k); if ($e) { if ($this->on($e)) $f[$k] = true; else unset($f[$k]); } }
			$v = $this->val($rPr, 'vertAlign'); if ($v === 'superscript') $f['sup'] = true; elseif ($v === 'subscript') $f['sub'] = true;
			$u = $this->val($rPr, 'u'); if ($u !== '' && $u !== 'none') $f['u'] = true;
		}
		foreach ($r->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE) continue;
			$n = $c->localName;
			if ($n === 'AlternateContent') { if ($ch = $this->choice($c)) foreach ($ch->childNodes as $d) if ($d->nodeType === XML_ELEMENT_NODE) $out = array_merge($out, $this->drawing($d)); continue; }
			if ($c->namespaceURI !== self::W) continue;
			if ($n === 't') $out[] = ['k' => 't', 't' => $c->textContent, 'f' => $f];
			elseif ($n === 'noBreakHyphen') $out[] = ['k' => 't', 't' => "\u{2011}", 'f' => $f];
			elseif ($n === 'tab' || $n === 'ptab') $out[] = ['k' => 'tab'];
			elseif ($n === 'br' || $n === 'cr') { $ty = $this->at($c, 'type'); if ($ty !== 'page' && $ty !== 'column') $out[] = ['k' => 'br']; }
			elseif ($n === 'sym') $out[] = ['k' => 'sym', 'n' => $c, 'f' => $f];
			elseif ($n === 'footnoteReference' || $n === 'endnoteReference') $out[] = ['k' => 'fn', 'id' => $this->at($c, 'id'), 'end' => $n === 'endnoteReference'];
			elseif ($n === 'drawing' || $n === 'pict' || $n === 'object') $out = array_merge($out, $this->drawing($c));
		}
		return $out;
	}

	private function drawing($d) {
		$out = []; $blips = $this->q('.//a:blip[@r:embed]', $d);
		foreach ($blips as $b) {
			$img = $this->ms->image(self::DOCPART, $b->getAttributeNS(self::R, 'embed')); if (!$img) continue;
			$ext = count($blips) === 1 ? ($this->q('.//wp:extent', $d)[0] ?? null) : null;
			if (!$ext) { $pic = $b; while ($pic && $pic->localName !== 'pic') $pic = $pic->parentNode; $ext = $pic ? ($this->q('.//a:xfrm/a:ext', $pic)[0] ?? null) : null; }
			$cx = $ext ? (int) $ext->getAttribute('cx') : 0; $cy = $ext ? (int) $ext->getAttribute('cy') : 0;
			if ($cx < 1 || $cy < 1) { $s = @getimagesizefromstring($img['bytes']); $cx = $s ? $s[0] * 9525 : 3000000; $cy = $s ? $s[1] * 9525 : 2000000; }
			$crop = $this->q('..//a:srcRect', $b);
			$out[] = ['k' => 'img', 'bytes' => $img['bytes'], 'ext' => $img['ext'], 'cx' => $cx, 'cy' => $cy, 'crop' => $crop ? $crop[0] : null];
		}
		if (count($blips) > 1 || ($blips && $this->q('.//w:txbxContent//w:t', $d))) $this->warnings[] = 'A figure in the manuscript is a group of pictures or has text boxes on top of it. Only the pictures were carried over; group it as one picture in the manuscript if the result differs.';
		if (!$blips) foreach ($this->q('.//v:imagedata[@r:id]', $d) as $v) {
			$img = $this->ms->image(self::DOCPART, $v->getAttributeNS(self::R, 'id')); if (!$img) continue;
			$css = $v->parentNode->getAttribute('style');
			$u = function ($k, $def) use ($css) {
				if (!preg_match('/(?:^|;)\s*' . $k . ':\s*([\d.]+)(pt|in|cm|mm|px)?/', $css, $m)) return $def;
				$x = ['pt' => 12700, 'in' => 914400, 'cm' => 360000, 'mm' => 36000, 'px' => 9525]; return (int) ($m[1] * $x[$m[2] ?? 'pt']);
			};
			$out[] = ['k' => 'img', 'bytes' => $img['bytes'], 'ext' => $img['ext'], 'cx' => max(1, $u('width', 1800000)), 'cy' => max(1, $u('height', 400000)), 'crop' => null];
		}
		if (!$out && ($d->localName === 'object' || $this->q('.//*[local-name()="chart" or local-name()="relIds" or local-name()="wsp" or local-name()="wgp"]', $d))) {
			$out[] = ['k' => 'lost'];
			$this->warnings[] = 'A chart, shape or embedded object in the manuscript could not be carried over. Its place is marked yellow: paste it there as a picture.';
		}
		return $out;
	}

	/* ================================================================== menyusun isi */

	private function compose(array $B, $shift) {
		$items = []; $n = count($B); $inRefs = false; $cnt = [0, 0, 0]; $F = $this->fmt; $guesses = []; $refs = [];
		$isCap = function ($i, $re) use (&$B) {
			if (!isset($B[$i]) || $B[$i]['k'] !== 'p' || $B[$i]['img'] || mb_strlen($B[$i]['text']) > 1200 || !preg_match($re, $B[$i]['text'])) return false;
			if ($B[$i]['cap']) return true;
			foreach ([-1, 1] as $d) { $o = $B[$i + $d] ?? null; if ($o && ($o['k'] === 'tbl' || $o['img'] || $o['lost'])) return true; }
			return false;
		};
		$isFig = function ($i) use (&$B) { return isset($B[$i]) && $B[$i]['k'] === 'p' && ($B[$i]['img'] || $B[$i]['lost']) && (mb_strlen($B[$i]['text']) < 40 || preg_match(self::FIGCAP, $B[$i]['text'])); };
		$isPic = function ($t) { return $t['k'] === 'img' || $t['k'] === 'lost'; };
		for ($i = 0; $i < $n; $i++) {
			$b = $B[$i]; $last = count($items) - 1;
			if ($b['k'] === 'tbl') {
				if (($eq = $this->eqTable($b['n'])) !== null) { foreach ($eq as $e) $items[] = ['n' => [$e]]; continue; }
				$inRefs = false; $cap = null;
				if ($last >= 0 && !empty($items[$last]['tcap'])) { $c = array_pop($items); $cap = $c['n'][0]; }
				elseif ($isCap($i + 1, self::TBLCAP) && !(isset($B[$i + 2]) && $B[$i + 2]['k'] === 'tbl')) $cap = $this->caption($B[++$i], 'tblcap', self::TBLCAP);
				list($t, $wide) = $this->table($b['n']);
				if (!$cap) $this->warnings[] = 'A table has no caption that starts with "Table" or "Tabel" and a number. Check the tables.';
				elseif (!$F['tblcapBelow']) $this->keepNext($cap);
				$nodes = $F['tblcapBelow'] ? [$t, $cap] : [$cap, $t];
				if (isset($B[$i + 1]) && $B[$i + 1]['k'] === 'p' && preg_match('/^(?:notes?|source|sumber|catatan|keterangan)\b/iu', $B[$i + 1]['text']) && mb_strlen($B[$i + 1]['text']) < 400) {   // catatan di bawah tabel
					$c = $F['table']['body0']; $nodes[] = $this->para(['pPr' => $c ? $this->setJc($c['pPr'], 'left') : null, 'rPr' => $c ? $c['rPr'] : $F['body']['rPr']], $B[++$i]['tok']);
				}
				$nodes[] = $this->gap();
				$items[] = ['n' => array_values(array_filter($nodes)), 'wide' => $wide]; $this->stats['tables']++;
				continue;
			}
			if ($b['lvl'] && !$b['img'] && !($inRefs && $b['guess'] !== '') && !$isCap($i, self::FIGCAP) && !$isCap($i, self::TBLCAP)) {
				$this->stats['sections']++;
				if (preg_match(self::REFHEAD, $b['text'])) { $inRefs = true; $items[] = ['n' => [$this->heading(1, $b, $cnt, 'refhead')]]; continue; }
				$inRefs = false; $lv = max(1, min(3, $b['guess'] === '' ? $b['lvl'] - $shift : $b['lvl']));
				if ($b['guess'] !== '' && !preg_match('/^\d/', $b['guess'])) $guesses[] = $b['guess'];
				$items[] = ['n' => [$this->heading($lv, $b, $cnt)]];
				continue;
			}
			if ($inRefs) { if ($b['text'] !== '') { $refs[] = $b; $items[] = ['ref' => count($refs) - 1, 'n' => []]; } continue; }
			if ($isCap($i, self::TBLCAP) && isset($B[$i + 1]) && $B[$i + 1]['k'] === 'tbl') { $items[] = ['tcap' => true, 'n' => [$this->caption($b, 'tblcap', self::TBLCAP)]]; continue; }
			if ($isFig($i)) {
				$cap = null; $pics = [$b];
				if (preg_match(self::FIGCAP, $b['text'])) {      // gambar dan keterangan dalam satu paragraf
					$tx = $b; $tx['tok'] = array_values(array_filter($b['tok'], function ($t) use ($isPic) { return !$isPic($t); }));
					$cap = $this->caption($tx, 'figcap', self::FIGCAP);
					$pics = [['tok' => array_values(array_filter($b['tok'], $isPic))] + $b];
				} else {
					while ($isFig($i + 1) && !preg_match(self::FIGCAP, $B[$i + 1]['text']) && !$isCap($i, self::FIGCAP)) $pics[] = $B[++$i];   // gambar (a), (b) berurutan
					if ($last >= 0 && !empty($items[$last]['fcap'])) { $c = array_pop($items); $cap = $c['n'][0]; }
					elseif ($isCap($i + 1, self::FIGCAP)) $cap = $this->caption($B[++$i], 'figcap', self::FIGCAP);
					else $this->warnings[] = 'A figure has no caption that starts with "Figure", "Fig." or "Gambar" and a number. Check the figures.';
				}
				$wide = false;
				if ($this->colW < $this->fullW * 0.7) foreach ($pics as $q) {
					$sum = 0; $ar = 0;
					foreach ($q['tok'] as $t) if ($t['k'] === 'img') { $sum += $t['cx'] / 635; $ar = max($ar, $t['cx'] / $t['cy']); }
					if ($sum > $this->colW * 1.35 && ($ar > 1.9 || $q['img'] > 1)) $wide = true;
				}
				$figs = [];
				foreach ($pics as $q) $figs[] = $this->para(['pPr' => $this->figPPr(), 'rPr' => $F['figcap']['rPr']], $this->fit($q['tok'], $wide ? $this->fullW : $this->colW), ['cap' => true]);
				$nodes = array_values(array_filter($F['figcapAbove'] ? array_merge([$cap], $figs) : array_merge($figs, [$cap])));
				foreach ($nodes as $k => $x) if ($k < count($nodes) - 1) $this->keepNext($x);
				$items[] = ['n' => $nodes, 'wide' => $wide]; $this->stats['figures']++;
				continue;
			}
			if ($isCap($i, self::FIGCAP) && $isFig($i + 1) && !$isCap($i + 2, self::FIGCAP)) { $items[] = ['fcap' => true, 'n' => [$this->caption($b, 'figcap', self::FIGCAP)]]; continue; }
			if ($b['math'] && ($lab = $this->eqLabel($b['text'])) !== null) {
				$ms = array_values(array_filter($b['tok'], function ($t) { return $t['k'] === 'math'; }));
				$items[] = ['n' => $lab === '' ? [$this->equation($ms, '')] : [$this->equation($ms, $lab), $this->gap()]]; $this->stats['equations']++; continue;
			}
			$items[] = ['n' => [$this->para($F['body'], $this->fit($b['tok'], $this->colW), $b['num'] !== '' ? ['num' => [$this->mapNum($b['num']), $b['ilvl']]] : [])]];
		}
		$this->references($items, $refs);
		if ($guesses) $this->warnings[] = 'These lines had no heading style but look like headings, so they were formatted as headings: ' . implode('; ', array_slice($guesses, 0, 8)) . (count($guesses) > 8 ? '; …' : '') . '.';
		if (!$refs) $this->warnings[] = 'No reference list was found in the manuscript (heading "References" or "Daftar Pustaka").';
		return $items;
	}

	/** Daftar pustaka: penomoran mengikuti referensi */
	private function references(array &$items, array $refs) {
		if (!$refs) return;
		$f = $this->fmt['ref']; $auto = !empty($f['x']['num']); $style = null;
		if (preg_match('/^(\[?)\d+([\].)]+)(\s*)/u', ltrim((string) $f['raw']), $m)) $style = [$m[1], $m[2], strpos($m[3], "\t") !== false ? "\t" : ' '];
		$re = '/^\s*(?:\[\d+\]|\d+[.)])\s*/u'; $numbered = 0;
		foreach ($refs as $r) if ($r['num'] !== '' || preg_match($re, $r['raw'])) $numbered++;
		$numbered = $numbered > count($refs) / 2;
		if ($numbered && !$auto && !$style && isset($this->roles['ref'])) $this->warnings[] = 'The reference file has an unnumbered list of references, but this manuscript numbers them. The numbers were kept; check the citation style.';
		if (!$numbered && ($auto || $style)) $this->warnings[] = 'The reference file numbers its list of references, but this manuscript does not. No numbers were added; check the citation style.';
		$n = 0;
		foreach ($items as $k => $it) {
			if (!isset($it['ref'])) continue;
			$r = $refs[$it['ref']]; $tok = $r['tok']; $n++; $o = [];
			if (preg_match($re, $r['raw'], $m)) $tok = $this->dropTok($tok, mb_strlen($m[0]));
			if (!$numbered) { if ($auto) $o['nonum'] = true; }
			elseif (!$auto) $o['pre'] = $style ? $style[0] . $n . $style[1] . $style[2] : '[' . $n . '] ';
			$items[$k]['n'] = [$this->para($f, $tok, $o)];
			$this->stats['references']++;
		}
	}

	private function heading($lv, array $b, array &$cnt, $role = null) {
		$f = $this->fmt[$role ?: 'h' . $lv]; $tok = $b['tok']; $ref = ltrim((string) $f['raw']);
		if (preg_match(self::HEADNUM, $b['raw'], $m)) $tok = $this->dropTok($tok, mb_strlen($m[0]));
		$text = preg_replace(self::HEADNUM, '', $b['text']);
		// bagian penutup (Acknowledgement, References, ...) bernomor hanya bila judul daftar pustaka di referensi bernomor
		$rh = $this->fmt['refhead']; $backNum = preg_match(self::HEADNUM, ltrim((string) $rh['raw'])) || !empty($rh['x']['num']);
		$plain = ($role === 'refhead' || ($lv === 1 && preg_match(self::UNNUMBERED, $text))) && !$backNum;
		// besar-kecil huruf judul mengikuti referensi
		$tr = null;
		if ($ref !== '' && empty($f['derived']) && $this->isUpper(preg_replace(self::HEADNUM, '', $ref))) $tr = 'mb_strtoupper';
		elseif ($ref !== '' && $this->isUpper($text) && preg_match('/^' . DocxToJats::BACK_TITLES . '$/iu', $text)) $tr = function ($s) { return preg_replace_callback('/(?<=\s)(?:And|Of|Dan)(?=\s)/u', function ($w) { return mb_strtolower($w[0]); }, mb_convert_case($s, MB_CASE_TITLE)); };
		if ($tr) foreach ($tok as $k => $t) if ($t['k'] === 't') $tok[$k]['t'] = $tr($t['t']);
		$o = ['head' => true];
		if (!$plain) {
			$cnt[$lv - 1]++; for ($k = $lv; $k < 3; $k++) $cnt[$k] = 0;
			if (empty($f['x']['num'])) $o['pre'] = $this->headNum($lv, $cnt);
		} elseif (!empty($f['x']['num'])) $o['nonum'] = true;
		$p = $this->para($f, $tok, $o);
		$this->keepNext($p);
		return $p;
	}

	/** nomor judul yang diketik, mengikuti pola di referensi; null bila referensi tidak memakai nomor */
	private function headNum($lv, array $c) {
		$pat = function ($l) {
			$raw = !empty($this->fmt['h' . $l]['derived']) ? '' : ltrim((string) $this->fmt['h' . $l]['raw']);
			if (preg_match('/^(\d+(?:\.\d+)*)([.)]?)(\s+)/u', $raw, $m)) return ['1', $m[2], $m[3], substr_count($m[1], '.')];
			if (preg_match('/^([IVX]+)([.)])(\s+)/u', $raw, $m)) return ['I', $m[2], $m[3], 0];
			if (preg_match('/^([A-Za-z])([.)])(\s+)/u', $raw, $m)) return [ctype_upper($m[1]) ? 'A' : 'a', $m[2], $m[3], 0];
			return null;
		};
		$p = $pat($lv);
		if (!$p) {   // tingkat ini tidak ada contohnya: turunkan dari Heading 1
			$q = !empty($this->fmt['h' . $lv]['derived']) ? $pat(1) : null;
			if (!$q || $q[0] !== '1') return null;
			$p = ['1', $q[1], $q[2], $lv - 1];
		}
		$n = $c[$lv - 1];
		if ($p[0] === '1') $s = $lv > 1 && $p[3] >= $lv - 1 ? implode('.', array_map(function ($v) { return max(1, $v); }, array_slice($c, 0, $lv))) : (string) $n;
		elseif ($p[0] === 'I') { $s = ''; $v = $n; foreach (['X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $k => $d) while ($v >= $d) { $s .= $k; $v -= $d; } }
		else $s = chr(($p[0] === 'A' ? 64 : 96) + min(26, $n));
		return $s . $p[1] . (strpos($p[2], "\t") !== false ? "\t" : ' ');
	}

	private function caption(array $b, $role, $re) {
		$f = $this->fmt[$role]; $tok = $b['tok'];
		if (!preg_match($re, $b['raw'], $m)) return $this->para($f, $tok, ['cap' => true]);
		$tok = $this->dropTok($tok, mb_strlen($m[0]));
		$lab = preg_replace('/^(\D*?)\.?[\s\x{00A0}]*(\d+[a-z]?|[IVX]+)$/u', '$1 $2', $m[1]); $sep = '. ';
		$fig = $role === 'figcap';
		if (preg_match($fig ? '/^\s*(Fig(?:ure)?\.?|Gambar)\s*\d+[a-z]?(\s*[.:]?\s*)/iu' : '/^\s*(Table|Tabel)\s*(?:\d+[a-z]?|[IVX]+)(\s*[.:]?\s*)/iu', (string) $f['raw'], $r)) {
			$sep = rtrim($r[2]) . ' ';
			// kata "Figure"/"Fig." mengikuti referensi bila bahasanya sama
			if (preg_match('/gambar|tabel/i', $r[1]) === preg_match('/gambar|tabel/i', $lab)) $lab = preg_replace('/^\D+(?=(?:\d+[a-z]?|[IVX]+)$)/u', $r[1] . ' ', $lab);
		}
		return $this->para($f, $tok, ['cap' => true, 'pre' => $lab . $sep, 'preLab' => true]);
	}

	/* ------------------------------------------------------------------ rumus */

	/** nomor rumus bila teksnya hanya nomor; '' tanpa nomor; null bila ada teks lain */
	private function eqLabel($t) {
		$t = trim(preg_replace('/[\s\x{00A0}.…·•_–-]+/u', ' ', $t));
		if ($t === '' || $t === ',') return '';
		return preg_match('/^[(\[]?\s*(?:(?:eq(?:uation)?|pers(?:amaan)?)\s*)?(\d+[a-z]?)\s*[)\]]?\s*,?$/iu', $t, $m) ? '(' . $m[1] . ')' : null;
	}

	private function equation(array $maths, $label) {
		$F = $this->fmt['body'];
		$mk = function () use ($maths) {
			$op = $this->doc->createElementNS(self::M, 'm:oMathPara');
			$pr = $this->doc->createElementNS(self::M, 'm:oMathParaPr'); $jc = $this->doc->createElementNS(self::M, 'm:jc'); $jc->setAttributeNS(self::M, 'm:val', 'center'); $pr->appendChild($jc); $op->appendChild($pr);
			foreach ($maths as $m) $op->appendChild($this->math($m['n']));
			return $op;
		};
		$flat = function ($jc) use ($F) { $x = $F['pPr'] ? $F['pPr']->cloneNode(true) : $this->el('pPr'); $this->put($x, $this->el('ind', ['left' => 0, 'right' => 0, 'firstLine' => 0]), self::PPR_ORDER); return $this->setJc($x, $jc); };
		if ($label === '') { $p = $this->el('p'); $p->appendChild($flat('center')); $p->appendChild($mk()); return $p; }
		$w = $this->colW; $side = 560; $ws = [$side, $w - 2 * $side, $side];
		$t = $this->el('tbl'); $tp = $this->el('tblPr'); $tp->appendChild($this->el('tblW', ['w' => $w, 'type' => 'dxa']));
		$bd = $this->el('tblBorders'); foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $s) $bd->appendChild($this->el($s, ['val' => 'nil'])); $tp->appendChild($bd);
		$tp->appendChild($this->el('tblLayout', ['type' => 'fixed']));
		$mr = $this->el('tblCellMar'); foreach (['left', 'right'] as $s) $mr->appendChild($this->el($s, ['w' => 0, 'type' => 'dxa'])); $tp->appendChild($mr);
		$t->appendChild($tp); $g = $this->el('tblGrid'); foreach ($ws as $x) $g->appendChild($this->el('gridCol', ['w' => $x])); $t->appendChild($g);
		$tr = $this->el('tr'); $trp = $this->el('trPr'); $trp->appendChild($this->el('cantSplit')); $tr->appendChild($trp);
		foreach ($ws as $k => $x) {
			$tc = $this->el('tc'); $pr = $this->el('tcPr'); $pr->appendChild($this->el('tcW', ['w' => $x, 'type' => 'dxa'])); $pr->appendChild($this->el('vAlign', ['val' => 'center'])); $tc->appendChild($pr);
			$p = $this->el('p'); $p->appendChild($flat($k === 2 ? 'right' : 'center'));
			if ($k === 1) $p->appendChild($mk()); elseif ($k === 2) $p->appendChild($this->run($F['rPr'], $label));
			$tc->appendChild($p); $tr->appendChild($tc);
		}
		$t->appendChild($tr);
		return $t;
	}

	/** tabel tata letak rumus di naskah -> rumus; null bila tabel biasa */
	private function eqTable($tbl) {
		$out = [];
		foreach ($this->kids($tbl, 'tr') as $tr) {
			$tcs = $this->kids($tr, 'tc'); if (count($tcs) > 4) return null;
			$ms = []; $text = '';
			foreach ($tcs as $tc) foreach ($this->blocks($tc) as $p) {
				if ($p->localName !== 'p') return null;
				$x = $this->msPara($p); if ($x['img']) return null;
				$text .= ' ' . $x['text']; foreach ($x['tok'] as $t) if ($t['k'] === 'math') $ms[] = $t;
			}
			$l = $this->eqLabel($text);
			if (!$ms && $l === '') continue;
			if (!$ms || $l === null) return null;
			$out[] = [$ms, $l];
		}
		if (!$out) return null;
		$r = []; foreach ($out as $e) { $r[] = $this->equation($e[0], $e[1]); if ($e[1] !== '') $r[] = $this->gap(); $this->stats['equations']++; }
		return $r;
	}

	private function math($om) {
		$c = $this->doc->importNode($om, true);
		foreach ($this->q('.//w:del|.//w:rPrChange|.//w:bookmarkStart|.//w:bookmarkEnd|.//w:commentRangeStart|.//w:commentRangeEnd|.//w:proofErr', $c) as $x) if ($x->parentNode) $x->parentNode->removeChild($x);
		foreach ($this->q('.//w:ins', $c) as $x) { while ($x->firstChild) $x->parentNode->insertBefore($x->firstChild, $x); $x->parentNode->removeChild($x); }
		$s = $this->val($this->fmt['body']['rPr'], 'sz');
		foreach ($this->q('.//w:rPr', $c) as $x) {
			$this->dropKids($x, ['sz', 'szCs', 'color', 'highlight', 'rStyle', 'lang', 'shd']);
			if ($s !== '') foreach (['sz', 'szCs'] as $k) $this->put($x, $this->el($k, ['val' => $s]), self::RPR_ORDER);
		}
		return $c;
	}

	/* ------------------------------------------------------------------ tabel */

	/** @return array [w:tbl, lebar penuh?] */
	private function table($src) {
		$T = $this->fmt['table']; $F = $this->fmt['body'];
		$g0 = $this->kid($src, 'tblGrid'); $grid = [];
		if ($g0) foreach ($this->kids($g0, 'gridCol') as $g) $grid[] = max(1, (int) $this->at($g, 'w'));
		$rows = [];
		foreach ($src->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE) { if ($c->localName === 'tr') $rows[] = $c; elseif (in_array($c->localName, ['sdt', 'ins', 'customXml'], true)) foreach ($this->q('.//w:tr', $c) as $r) $rows[] = $r; }
		$nc = 0;
		foreach ($rows as $r) { $k = 0; foreach ($this->kids($r, 'tc') as $tc) $k += max(1, (int) $this->val($this->kid($tc, 'tcPr'), 'gridSpan')); $nc = max($nc, $k); }
		if (count($grid) < $nc || !$grid) $grid = array_fill(0, max(1, $nc), 1000);
		$sum = array_sum($grid); $layout = (bool) $this->q('.//w:drawing|.//w:pict', $src);   // tabel berisi gambar: hanya tata letak
		$two = $this->colW < $this->fullW * 0.7;
		$wide = $two && ($nc >= 6 || ($nc >= 4 && $sum > $this->colW * 1.5));
		$w = $wide ? $this->fullW : $this->colW;
		$t = $this->el('tbl');
		$tp = !$layout && $T['tblPr'] ? $T['tblPr']->cloneNode(true) : $this->el('tblPr');
		if (!$layout && !$T['tblPr']) { $bd = $this->el('tblBorders'); foreach (['top' => 8, 'bottom' => 8, 'insideH' => 2] as $s => $z) $bd->appendChild($this->el($s, ['val' => 'single', 'sz' => $z, 'space' => 0, 'color' => 'auto'])); $tp->appendChild($bd); }
		foreach ([$this->el('tblW', ['w' => $w, 'type' => 'dxa']), $this->el('jc', ['val' => 'center']), $this->el('tblLayout', ['type' => 'fixed'])] as $e) $this->put($tp, $e, self::TBLPR_ORDER);
		$t->appendChild($tp);
		foreach ($grid as $k => $g) $grid[$k] = (int) round($g * $w / $sum);
		$tg = $this->el('tblGrid'); foreach ($grid as $g) $tg->appendChild($this->el('gridCol', ['w' => $g])); $t->appendChild($tg);
		// baris kepala: ditandai tblHeader, atau baris pertama (beserta gabungan vertikalnya)
		$nr = count($rows); $head = $nr < 2 ? 0 : 1;
		foreach ($rows as $i => $r) { $trp = $this->kid($r, 'trPr'); if ($trp && $this->kid($trp, 'tblHeader')) $head = max($head, $i + 1); }
		if ($head === 1 && $nr > 2) foreach ($this->kids($rows[1], 'tc') as $tc) { $v = $this->kid($tc, 'tcPr') ? $this->kid($this->kid($tc, 'tcPr'), 'vMerge') : null; if ($v && $this->at($v, 'val') !== 'restart') { $head = 2; break; } }
		foreach ($rows as $ri => $r) {
			$tr = $this->el('tr'); $trp = $this->el('trPr'); $sp = $this->kid($r, 'trPr'); $col = 0; $isH = $ri < $head && !$layout;
			if ($sp) foreach (['gridBefore', 'gridAfter'] as $g) if ($e = $this->kid($sp, $g)) { $trp->appendChild($this->doc->importNode($e, true)); if ($g === 'gridBefore') $col = (int) $this->at($e, 'val'); }
			$trp->appendChild($this->el('cantSplit')); if ($isH) $trp->appendChild($this->el('tblHeader'));
			$tr->appendChild($trp);
			foreach ($this->kids($r, 'tc') as $tc) {
				$pr = $this->kid($tc, 'tcPr'); $span = max(1, (int) $this->val($pr, 'gridSpan')); $cw = array_sum(array_slice($grid, $col, $span));
				$c = $isH ? $T['head'] : ($col === 0 ? $T['body0'] : $T['bodyN']);
				$n = $this->el('tc'); $np = $this->el('tcPr');
				$np->appendChild($this->el('tcW', ['w' => $cw, 'type' => 'dxa']));
				if ($span > 1) $np->appendChild($this->el('gridSpan', ['val' => $span]));
				$vm = $pr ? $this->kid($pr, 'vMerge') : null; if ($vm) $np->appendChild($this->doc->importNode($vm, true));
				if (!$layout) {
					$bor = $ri === $nr - 1 && !empty($T['last']['bor']) ? $T['last']['bor'] : ($c['bor'] ?? null);
					if ($bor) {
						$bor = $bor->cloneNode(true);
						if ($isH && $head > 1) $this->dropKids($bor, $ri === 0 ? ['bottom'] : ['top']);
						if ($bor->hasChildNodes()) $np->appendChild($bor);
					}
					if (!empty($c['shd'])) $np->appendChild($c['shd']->cloneNode(true));
				}
				$va = $pr ? $this->kid($pr, 'vAlign') : null; $np->appendChild($va ? $this->doc->importNode($va, true) : $this->el('vAlign', ['val' => 'center']));
				$n->appendChild($np);
				$fm = ['pPr' => $c ? $c['pPr'] : $this->cellPPr($col === 0 && !$isH ? 'left' : 'center'), 'rPr' => $c ? $c['rPr'] : $F['rPr']];
				$last = null; $bl = $this->blocks($tc); $in = max(300, $cw - 220);
				foreach ($bl as $b) {
					if ($b->localName === 'tbl') { $save = [$this->colW, $this->fullW]; $this->colW = $this->fullW = $in; list($x) = $this->table($b); list($this->colW, $this->fullW) = $save; $n->appendChild($x); $last = 'tbl'; continue; }
					$x = $this->msPara($b); if ($x['text'] === '' && !$x['img'] && !$x['math'] && count($bl) > 1) continue;
					$o = $isH ? ['cap' => true] : ['cell' => true]; if ($x['num'] !== '') $o['num'] = [$this->mapNum($x['num']), $x['ilvl']];
					$n->appendChild($this->para($fm, $this->fit($x['tok'], $in), $o)); $last = 'p';
				}
				if ($last !== 'p') $n->appendChild($this->para($fm, []));
				$tr->appendChild($n); $col += $span;
			}
			$t->appendChild($tr);
		}
		if ($nc > 9) $this->warnings[] = 'A table has ' . $nc . ' columns. Check that its text still fits.';
		return [$t, $wide];
	}

	/* ------------------------------------------------------------------ paragraf & run hasil */

	/** perkecil gambar supaya muat di lebar yang tersedia */
	private function fit(array $tok, $w) {
		$max = $w * 635; $sum = 0;
		foreach ($tok as $t) if ($t['k'] === 'img') $sum += $t['cx'];
		if (!$sum) return $tok;
		$k = $sum > $max ? ($max / $sum >= 0.45 ? $max / $sum * 0.995 : 0) : 1;   // 0: terlalu kecil bila berjajar, jadi ditumpuk
		foreach ($tok as $i => $t) if ($t['k'] === 'img') {
			$s = $k ?: min(1, $max / $t['cx']); if ($t['cy'] * $s > 7200000) $s = 7200000 / $t['cy'];
			$tok[$i]['cx'] = (int) ($t['cx'] * $s); $tok[$i]['cy'] = (int) ($t['cy'] * $s);
		}
		return $tok;
	}

	/** paragraf sel bila referensi tidak punya contoh tabel */
	private function cellPPr($jc) { $x = $this->el('pPr'); $x->appendChild($this->el('spacing', ['before' => 30, 'after' => 30, 'line' => 240, 'lineRule' => 'auto'])); return $this->setJc($x, $jc); }

	private function figPPr() {
		$x = $this->fmt['figcap']['pPr'] ? $this->fmt['figcap']['pPr']->cloneNode(true) : $this->el('pPr');
		$this->dropKids($x, ['numPr']);
		$this->put($x, $this->el('spacing', ['before' => 120, 'after' => 60, 'line' => 240, 'lineRule' => 'auto']), self::PPR_ORDER);
		$this->put($x, $this->el('ind', ['left' => 0, 'right' => 0, 'firstLine' => 0]), self::PPR_ORDER);
		return $this->setJc($x, 'center');
	}

	/** opsi: pre (teks di depan), preLab, num [numId, ilvl], nonum, cap/head (abaikan tebal naskah), cell */
	private function para($f, array $tok, array $o = []) {
		$p = $this->el('p'); $pPr = !empty($f['pPr']) ? $f['pPr']->cloneNode(true) : null;
		if (!empty($o['num']) && $o['num'][0]) {
			$pPr = $pPr ?: $this->el('pPr'); $n = $this->el('numPr'); $n->appendChild($this->el('ilvl', ['val' => $o['num'][1]])); $n->appendChild($this->el('numId', ['val' => $o['num'][0]]));
			$this->dropKids($pPr, ['tabs']); $this->put($pPr, $n, self::PPR_ORDER);
			$this->put($pPr, $this->el('ind', ['left' => 360 * ($o['num'][1] + 1), 'hanging' => 360]), self::PPR_ORDER);
		}
		if (!empty($o['nonum'])) {
			$pPr = $pPr ?: $this->el('pPr'); $n = $this->el('numPr'); $n->appendChild($this->el('numId', ['val' => 0])); $this->put($pPr, $n, self::PPR_ORDER);
			$this->put($pPr, $this->el('ind', ['left' => 0, 'firstLine' => 0]), self::PPR_ORDER);
		}
		if ($pPr) $p->appendChild($pPr);
		$base = $f['rPr'] ?? null;
		if (isset($o['pre'])) foreach ($this->textRuns(!empty($o['preLab']) ? ($f['lab'] ?? $base) : $base, $o['pre'], []) as $r) $p->appendChild($r);
		// spasi/tab di awal paragraf berasal dari indentasi manual
		while ($tok && ($tok[0]['k'] === 'tab' || $tok[0]['k'] === 'br' || ($tok[0]['k'] === 't' && $this->norm($tok[0]['t']) === ''))) array_shift($tok);
		if ($tok && $tok[0]['k'] === 't') $tok[0]['t'] = preg_replace('/^[\s\x{00A0}]+/u', '', $tok[0]['t']);
		$this->emit($p, $tok, $base, !empty($o['cap']) || !empty($o['head']));
		return $p;
	}

	private function emit($p, array $tok, $base, $plain) {
		foreach ($tok as $t) {
			$f = $t['f'] ?? []; if ($plain) unset($f['b']);
			switch ($t['k']) {
				case 't': foreach ($this->textRuns($base, $t['t'], $f) as $r) $p->appendChild($r); break;
				case 'tab': $p->appendChild($this->run($base, ' ')); break;
				case 'br': $r = $this->run($base, null); $r->appendChild($this->el('br')); $p->appendChild($r); break;
				case 'sym': $r = $this->run($base, null, $f); $r->appendChild($this->doc->importNode($t['n'], true)); $p->appendChild($r); break;
				case 'math': $p->appendChild($this->math($t['n'])); break;
				case 'img': $r = $this->el('r'); $r->appendChild($this->picture($t)); $p->appendChild($r); break;
				case 'lost': $p->appendChild($this->run($base, '[figure: paste as picture]', ['hl' => true])); break;
				case 'fn': $x = $this->note($t); if ($x) $p->appendChild($x); break;
				case 'link':
					$u = $t['url']; if (!isset($this->linkMap[$u])) $this->linkMap[$u] = $this->ref->addRel(self::DOCPART, 'hyperlink', $u, true);
					$h = $this->el('hyperlink'); $h->setAttributeNS(self::R, 'r:id', $this->linkMap[$u]); $this->emit($h, $t['c'], $base, $plain); $p->appendChild($h); break;
			}
		}
	}

	private function textRuns($base, $text, array $f) {
		$out = [];
		foreach (preg_split('/(\t)/', str_replace(["\r", "\n"], ' ', $text), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $s) {
			if ($s === "\t") { $r = $this->run($base, null, $f); $r->appendChild($this->el('tab')); $out[] = $r; } else $out[] = $this->run($base, $s, $f);
		}
		return $out;
	}

	private function run($base, $text, array $f = []) {
		$r = $this->el('r'); $rp = $this->withFmt($base, $f); if ($rp->hasChildNodes()) $r->appendChild($rp);
		if ($text !== null) $r->appendChild($this->t($text, $this->doc));
		return $r;
	}

	private function t($s, $d) {
		$t = $d->createElementNS(self::W, 'w:t'); $t->appendChild($d->createTextNode(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s)));
		$t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve'); return $t;
	}

	private function withFmt($base, array $f, $d = null) {
		$d = $d ?: $this->doc;
		$rp = $base ? $base->cloneNode(true) : $d->createElementNS(self::W, 'w:rPr');
		$add = function ($n, $v = null) use ($d, $rp) { $e = $d->createElementNS(self::W, 'w:' . $n); if ($v !== null) $e->setAttributeNS(self::W, 'w:val', $v); $this->put($rp, $e, self::RPR_ORDER); };
		foreach (['b', 'i'] as $k) if (!empty($f[$k])) { $add($k); $add($k . 'Cs'); }
		if (!empty($f['u'])) $add('u', 'single');
		if (!empty($f['sup'])) $add('vertAlign', 'superscript'); elseif (!empty($f['sub'])) $add('vertAlign', 'subscript');
		if (!empty($f['hl'])) $add('highlight', 'yellow');
		return $rp;
	}

	private function picture(array $t) {
		$h = md5($t['bytes']);
		if (!isset($this->imgCache[$h])) {
			$types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'bmp' => 'image/bmp', 'tif' => 'image/tiff', 'tiff' => 'image/tiff', 'emf' => 'image/x-emf', 'wmf' => 'image/x-wmf', 'svg' => 'image/svg+xml'];
			$ext = preg_replace('/[^a-z0-9]/', '', $t['ext']) ?: 'png'; $name = 'media/layout' . (count($this->imgCache) + 1) . '.' . $ext;
			$this->ref->zip->addFromString('word/' . $name, $t['bytes']);
			$this->ref->contentType('Default', $ext, $types[$ext] ?? 'application/octet-stream');
			$this->imgCache[$h] = $this->ref->addRel(self::DOCPART, 'image', $name);
		}
		$id = 9000 + (++$this->imgN); $cx = (int) $t['cx']; $cy = (int) $t['cy']; $nm = 'id="' . $id . '" name="Picture ' . $this->imgN . '"';
		$crop = ''; if ($t['crop']) foreach (['l', 't', 'r', 'b'] as $k) if (preg_match('/^-?\d+$/', $t['crop']->getAttribute($k))) $crop .= ' ' . $k . '="' . $t['crop']->getAttribute($k) . '"';
		$x = new DOMDocument();
		$x->loadXML('<w:drawing xmlns:w="' . self::W . '" xmlns:r="' . self::R . '" xmlns:wp="' . self::WP . '" xmlns:a="' . self::A . '" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
			. '<wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:docPr ' . $nm . '/>'
			. '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr ' . $nm . '/><pic:cNvPicPr/></pic:nvPicPr>'
			. '<pic:blipFill><a:blip r:embed="' . $this->imgCache[$h] . '"/><a:srcRect' . $crop . '/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
			. '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing>');
		return $this->doc->importNode($x->documentElement, true);
	}

	/* ------------------------------------------------------------------ catatan kaki & daftar */

	/** bagian XML tambahan (footnotes/numbering) di berkas hasil; dibuat bila referensi belum punya */
	private function part($name, $inner) {
		$path = 'word/' . $name . '.xml'; $d = $this->ref->xml($path);
		if ($d) return $d;
		$d = new DOMDocument('1.0', 'UTF-8'); $d->loadXML('<w:' . $name . ' xmlns:w="' . self::W . '">' . $inner . '</w:' . $name . '>');
		$this->ref->setXml($path, $d); $this->ref->addRel(self::DOCPART, $name, $name . '.xml');
		$this->ref->contentType('Override', '/' . $path, 'application/vnd.openxmlformats-officedocument.wordprocessingml.' . $name . '+xml');
		return $d;
	}

	private function note(array $t) {
		$k = $t['end'] ? 'endnote' : 'footnote'; $src = $this->ms->xml('word/' . $k . 's.xml'); if (!$src) return null;
		$text = '';
		foreach ($this->q('//w:' . $k, $src) as $x) if ($this->at($x, 'id') === $t['id']) foreach ($this->q('.//w:t', $x) as $w) $text .= $w->textContent;
		$text = $this->norm($text); if ($text === '') return null;
		$d = $this->part('footnotes', '<w:footnote w:type="separator" w:id="-1"><w:p><w:r><w:separator/></w:r></w:p></w:footnote><w:footnote w:type="continuationSeparator" w:id="0"><w:p><w:r><w:continuationSeparator/></w:r></w:p></w:footnote>');
		$id = 0; foreach ($this->q('//w:footnote', $d) as $x) $id = max($id, (int) $this->at($x, 'id')); $id++;
		$mk = function ($name, $a = []) use ($d) { $e = $d->createElementNS(self::W, 'w:' . $name); foreach ($a as $n => $v) $e->setAttributeNS(self::W, 'w:' . $n, (string) $v); return $e; };
		$font = $this->kid($this->fmt['body']['rPr'], 'rFonts');
		$run = function ($sup, $child) use ($mk, $d, $font) { $r = $mk('r'); $x = $mk('rPr'); if ($font) $x->appendChild($d->importNode($font, true)); $x->appendChild($mk('sz', ['val' => 16])); if ($sup) $x->appendChild($mk('vertAlign', ['val' => 'superscript'])); $r->appendChild($x); $r->appendChild($child); return $r; };
		$fn = $mk('footnote', ['id' => $id]); $p = $mk('p'); $pp = $mk('pPr'); $pp->appendChild($mk('spacing', ['after' => 0, 'line' => 240, 'lineRule' => 'auto'])); $pp->appendChild($mk('jc', ['val' => 'both'])); $p->appendChild($pp);
		$p->appendChild($run(true, $mk('footnoteRef'))); $p->appendChild($run(false, $this->t(' ' . $text, $d))); $fn->appendChild($p); $d->documentElement->appendChild($fn);
		$this->stats['footnotes']++;
		$r = $this->run($this->fmt['body']['rPr'], null, ['sup' => true]); $r->appendChild($this->el('footnoteReference', ['id' => $id])); return $r;
	}

	/** salin definisi daftar bernomor/berpoin dari naskah; @return int numId baru (0 bila tidak ada) */
	private function mapNum($id) {
		if (isset($this->numMap[$id])) return $this->numMap[$id];
		$src = $this->ms->xml('word/numbering.xml'); if (!$src) return $this->numMap[$id] = 0;
		$num = null; foreach ($this->q('//w:num', $src) as $x) if ($this->at($x, 'numId') === (string) $id) $num = $x;
		$aid = $this->val($num, 'abstractNumId'); $abs = null; $allAbs = $this->q('//w:abstractNum', $src);
		foreach ($allAbs as $x) if ($this->at($x, 'abstractNumId') === $aid) $abs = $x;
		if (!$num || !$abs) return $this->numMap[$id] = 0;
		if (!$this->kids($abs, 'lvl')) { $ln = $this->val($abs, 'numStyleLink'); foreach ($allAbs as $x) if ($ln !== '' && $this->val($x, 'styleLink') === $ln) $abs = $x; }
		$d = $this->part('numbering', ''); $na = 0; $nn = 0; $firstNum = null; $lastNum = null;
		foreach ($this->q('//w:abstractNum', $d) as $x) $na = max($na, (int) $this->at($x, 'abstractNumId'));
		foreach ($this->q('/w:numbering/w:num', $d) as $x) { $nn = max($nn, (int) $this->at($x, 'numId')); $firstNum = $firstNum ?: $x; $lastNum = $x; }
		$na++; $nn++;
		$c = $d->importNode($abs, true); $c->setAttributeNS(self::W, 'w:abstractNumId', (string) $na); $this->dropKids($c, ['nsid', 'tmpl', 'styleLink', 'numStyleLink', 'name']);
		$d->documentElement->insertBefore($c, $firstNum);
		foreach ($this->q('.//w:pStyle|.//w:lvlPicBulletId', $c) as $x) $x->parentNode->removeChild($x);
		foreach ($this->q('.//w:lvl/w:rPr', $c) as $x) $this->dropKids($x, ['sz', 'szCs', 'color', 'b', 'bCs', 'highlight']);
		$e = $d->createElementNS(self::W, 'w:num'); $e->setAttributeNS(self::W, 'w:numId', (string) $nn); $a = $d->createElementNS(self::W, 'w:abstractNumId'); $a->setAttributeNS(self::W, 'w:val', (string) $na); $e->appendChild($a);
		foreach ($this->kids($num, 'lvlOverride') as $o) $e->appendChild($d->importNode($o, true));
		$d->documentElement->insertBefore($e, $lastNum ? $lastNum->nextSibling : $c->nextSibling);
		return $this->numMap[$id] = $nn;
	}

	/* ------------------------------------------------------------------ bagian (section) & penyelesaian */

	private function assemble($body, array $items, $sect, $cols) {
		// gambar/tabel lebar di tata letak dua kolom memakai bagian satu kolom sendiri
		$groups = [['w' => false, 'n' => []]];
		foreach ($items as $it) {
			$w = !empty($it['wide']) && $cols > 1; $g = count($groups) - 1;
			if ($groups[$g]['w'] !== $w) { $groups[] = ['w' => $w, 'n' => []]; $g++; }
			foreach ($it['n'] as $n) $groups[$g]['n'][] = $n;
		}
		$last = count($groups) - 1;
		foreach ($groups as $gi => $g) {
			$s = $sect->cloneNode(true);
			if ($gi > 0) { $this->dropKids($s, ['headerReference', 'footerReference', 'titlePg', 'pgNumType']); $this->put($s, $this->el('type', ['val' => 'continuous']), self::SECT_ORDER); }
			if ($g['w']) $this->put($s, $this->el('cols'), self::SECT_ORDER);
			foreach ($g['n'] as $n) $body->appendChild($n);
			$e = $g['n'] ? end($g['n']) : null;
			if ($gi === $last) { if ($e && $e->localName === 'tbl') $body->appendChild($this->gap()); $body->appendChild($s); return; }
			if (!$e || $e->localName !== 'p') { $e = $this->gap(); $body->appendChild($e); }
			$pp = $this->kid($e, 'pPr'); if (!$pp) { $pp = $this->el('pPr'); $e->insertBefore($pp, $e->firstChild); }
			$this->put($pp, $s, self::PPR_ORDER);
		}
	}

	/** nomor halaman awal dari kolom Pages di OJS */
	private function pageStart($body) {
		if (!preg_match('/^\s*(\d+)/', (string) ($this->meta['pages'] ?? ''), $m)) { $this->warnings[] = 'The page range is empty in OJS, so the page numbering was left as in the reference.'; return; }
		foreach ($this->q('.//w:sectPr', $body) as $i => $s) {
			$pn = $this->kid($s, 'pgNumType');
			if ($i === 0) { $e = $pn ? $pn->cloneNode(true) : $this->el('pgNumType'); $e->setAttributeNS(self::W, 'w:start', $m[1]); $this->put($s, $e, self::SECT_ORDER); }
			elseif ($pn) $pn->removeAttributeNS(self::W, 'start');
		}
		$this->filled[] = 'first page number';
	}

	private function finish() {
		foreach ($this->q('//w:commentRangeStart|//w:commentRangeEnd|//w:r[w:commentReference]|//w:bookmarkStart|//w:bookmarkEnd', $this->doc) as $x) $x->parentNode->removeChild($x);
		// gambar dan tautan artikel lama yang tidak lagi dipakai
		$xml = $this->doc->saveXML(); $z = $this->ref->zip; $keep = '';
		foreach ($this->ref->rels(self::DOCPART) as $id => $r) {
			if (!in_array($r['type'], ['image', 'hyperlink', 'chart', 'oleObject', 'package', 'diagramData', 'diagramLayout', 'diagramQuickStyle', 'diagramColors', 'diagramDrawing'], true)) continue;
			if (strpos($xml, '"' . $id . '"') === false) $this->ref->removeRel(self::DOCPART, $id); elseif (!$r['ext']) $keep .= '|' . basename($r['target']) . '|';
		}
		$names = []; for ($i = 0; $i < $z->numFiles; $i++) $names[] = (string) $z->getNameIndex($i);
		foreach ($names as $n) if (substr($n, -5) === '.rels' && $n !== 'word/_rels/document.xml.rels' && preg_match_all('#Target="(?:[^"]*/)?([^"/]+)"#', (string) $z->getFromName($n), $mm)) $keep .= '|' . implode('|', $mm[1]) . '|';
		foreach ($names as $n) if (strpos($n, 'word/media/') === 0 && strpos($keep, '|' . basename($n) . '|') === false) $z->deleteName($n);
		// properti berkas: judul & penulis artikel ini, bukan artikel referensi
		if ($core = $this->ref->xml('docProps/core.xml')) {
			$set = ['title' => $this->plain($this->meta['title'] ?? ''), 'creator' => implode('; ', array_column($this->meta['authors'] ?? [], 'name')), 'subject' => '', 'keywords' => implode(', ', $this->meta['keywords'] ?? []), 'description' => '', 'lastModifiedBy' => ''];
			foreach ($core->documentElement->childNodes as $e) if ($e->nodeType === XML_ELEMENT_NODE && isset($set[$e->localName])) { while ($e->firstChild) $e->removeChild($e->firstChild); $e->appendChild($core->createTextNode($set[$e->localName])); }
		}
		$this->ref->contentType('Override', '/word/document.xml', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml');   // .dotx -> .docx
		$this->ref->flush();
	}

	/* ================================================================== menyunting paragraf referensi */

	/** pecah run supaya tiap run berisi satu unsur */
	private function splitRuns($p) {
		foreach ($this->q('.//w:r', $p) as $r) {
			if (!$this->owns($p, $r)) continue;
			$k = []; foreach ($r->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName !== 'rPr') $k[] = $c;
			$rp = $this->kid($r, 'rPr'); $at = $r;
			foreach (array_slice($k, 1) as $c) { $n = $p->ownerDocument->createElementNS(self::W, 'w:r'); if ($rp) $n->appendChild($rp->cloneNode(true)); $n->appendChild($c); $at->parentNode->insertBefore($n, $at->nextSibling); $at = $n; }
		}
	}

	private function owns($p, $n) { for ($x = $n->parentNode; $x; $x = $x->parentNode) if ($x->nodeType === XML_ELEMENT_NODE && $x->localName === 'p' && $x->namespaceURI === self::W) return $x->isSameNode($p); return false; }

	/** simpul teks milik paragraf ini (bukan kotak teks di dalamnya) */
	private function textNodes($p) {
		$o = [];
		foreach ($this->q('.//w:t|.//w:tab[parent::w:r]|.//w:br[parent::w:r]', $p) as $t) if ($this->owns($p, $t)) $o[] = $t;
		return $o;
	}
	private function nodeText($t) { return $t->localName === 't' ? $t->textContent : ($t->localName === 'tab' ? "\t" : ' '); }
	private function text($p) { $s = ''; foreach ($this->textNodes($p) as $t) $s .= $this->nodeText($t); return $s; }
	private function setNodeText($t, $s) { while ($t->firstChild) $t->removeChild($t->firstChild); $t->appendChild($t->ownerDocument->createTextNode($s)); $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve'); }

	/** ganti $len karakter mulai $start dengan potongan teks; format mengikuti run terpanjang di rentang itu */
	private function subst($p, $start, $len, array $segs) {
		$this->splitRuns($p); $pos = 0; $anchor = null; $rp = null; $best = -1; $before = null; $d = $p->ownerDocument; $end = $start + $len;
		foreach ($this->textNodes($p) as $t) {
			$s = $this->nodeText($t); $l = mb_strlen($s); $a = $pos; $pos += $l; $r = $t->parentNode;
			if ($pos <= $start) { $before = $r; continue; }
			if ($a >= $end) break;
			$from = max(0, $start - $a); $to = min($l, $end - $a);
			if ($to - $from > $best) { $best = $to - $from; $rp = $this->kid($r, 'rPr'); }
			if (!$anchor) {
				$anchor = $d->createElementNS(self::W, 'w:r');
				if ($from > 0) { $left = $r->cloneNode(true); $this->setNodeText($this->kid($left, 't'), mb_substr($s, 0, $from)); $r->parentNode->insertBefore($left, $r); }
				$r->parentNode->insertBefore($anchor, $r);
			}
			$rest = mb_substr($s, $to);
			if ($rest === '') $r->parentNode->removeChild($r); else $this->setNodeText($t, $rest);
		}
		if (!$anchor) { $anchor = $d->createElementNS(self::W, 'w:r'); if ($before) { $rp = $this->kid($before, 'rPr'); $before->parentNode->insertBefore($anchor, $before->nextSibling); } else $p->appendChild($anchor); }
		$this->insertSegs($anchor, $rp, $segs);
	}

	private function insertSegs($anchor, $rp, array $segs) {
		$d = $anchor->ownerDocument;
		if ($rp) { $rp = $rp->cloneNode(true); $this->dropKids($rp, ['vertAlign', 'rPrChange']); }
		foreach ($segs as $g) { if ((string) $g['t'] === '') continue; $n = $d->createElementNS(self::W, 'w:r'); $n->appendChild($this->withFmt($rp, $g, $d)); $n->appendChild($this->t($g['t'], $d)); $anchor->parentNode->insertBefore($n, $anchor); }
		$anchor->parentNode->removeChild($anchor);
	}

	/** ganti seluruh teks paragraf; format mengikuti run terpanjang, gambar di dalamnya dipertahankan */
	private function setText($p, array $segs) {
		$m = $this->mainRun($p); $rp = $m && $this->kid($m, 'rPr') ? $this->kid($m, 'rPr')->cloneNode(true) : null;
		$this->splitRuns($p);
		foreach ($this->textNodes($p) as $t) { $r = $t->parentNode; $h = $r->parentNode; $h->removeChild($r); if ($h->localName === 'hyperlink' && !$this->q('./w:r', $h) && $h->parentNode) $h->parentNode->removeChild($h); }
		$anchor = $p->ownerDocument->createElementNS(self::W, 'w:r'); $p->appendChild($anchor);
		$this->insertSegs($anchor, $rp, $segs);
	}

	/** kosongkan paragraf yang teksnya milik artikel lama; dihapus bila aman */
	private function blank($i) {
		$p = $this->paras[$i]; if (!$p->parentNode) return;
		$keep = $this->q('./w:pPr/w:sectPr|.//w:drawing|.//w:pict', $p);
		if (!$keep && ($p->parentNode->localName === 'body' || count($this->kids($p->parentNode, 'p')) > 1)) $p->parentNode->removeChild($p); else $this->setText($p, []);
	}

	/* ================================================================== pembantu */

	private function readStyles(DocxLayoutPackage $pk) {
		$d = $pk->xml('word/styles.xml'); $raw = []; $out = [];
		if (!$d) return $out;
		$dd = $this->q('/w:styles/w:docDefaults/w:rPrDefault/w:rPr/w:sz', $d); if ($dd) $out['_sz'] = (int) $this->at($dd[0], 'val');
		foreach ($this->q('/w:styles/w:style', $d) as $s) {
			$id = $this->at($s, 'styleId'); $x = ['type' => $this->at($s, 'type'), 'name' => $this->val($s, 'name'), 'base' => $this->val($s, 'basedOn')];
			if ($x['type'] === 'paragraph' && in_array($this->at($s, 'default'), ['1', 'true'], true)) $out['_default'] = $id;
			if ($r = $this->kid($s, 'rPr')) {
				if (($v = $this->val($r, 'sz')) !== '') $x['sz'] = (int) $v;
				foreach (['b', 'i'] as $k) if ($e = $this->kid($r, $k)) $x[$k] = $this->on($e);
				if (($f = $this->kid($r, 'rFonts')) && $this->at($f, 'ascii') !== '') $x['font'] = $this->at($f, 'ascii');
			}
			if ($p = $this->kid($s, 'pPr')) {
				if (($v = $this->val($p, 'jc')) !== '') $x['jc'] = $v;
				if (($v = $this->val($p, 'outlineLvl')) !== '') $x['lvl'] = (int) $v + 1;
				if ($n = $this->kid($p, 'numPr')) { if (($v = $this->val($n, 'numId')) !== '') $x['num'] = $v; $x['ilvl'] = (int) $this->val($n, 'ilvl'); }
			}
			if (preg_match('/^heading (\d)$/i', $x['name'], $m)) $x['lvl'] = (int) $m[1];
			$raw[$id] = $x;
		}
		foreach ($raw as $id => $x) {
			$b = $x['base']; $g = 0;
			while ($b !== '' && isset($raw[$b]) && $g++ < 12) { foreach ($raw[$b] as $k => $v) if (!isset($x[$k]) && !in_array($k, ['type', 'name', 'base'], true)) $x[$k] = $v; $b = $raw[$b]['base']; }
			if (($x['lvl'] ?? 0) > 9) $x['lvl'] = 0;
			if (($x['num'] ?? '') === '0') $x['num'] = '';
			$out[$id] = $x;
		}
		return $out;
	}

	private function q($expr, $ctx) {
		$d = $ctx instanceof DOMDocument ? $ctx : $ctx->ownerDocument; $h = spl_object_hash($d);
		if (!isset($this->xps[$h])) {
			$x = new DOMXPath($d);
			foreach (['w' => self::W, 'r' => self::R, 'm' => self::M, 'a' => self::A, 'wp' => self::WP, 'mc' => self::MC, 'v' => self::VML] as $k => $v) $x->registerNamespace($k, $v);
			$this->xps[$h] = [$x, $d];   // simpan dokumennya supaya hash tidak dipakai ulang
		}
		$r = $this->xps[$h][0]->query($expr, $ctx);
		return $r ? iterator_to_array($r, false) : [];
	}

	private function kid($el, $name) { if ($el) foreach ($el->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $name && $c->namespaceURI === self::W) return $c; return null; }
	private function kids($el, $name) { $o = []; foreach ($el->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $name && $c->namespaceURI === self::W) $o[] = $c; return $o; }
	private function at($el, $a) { return $el->getAttributeNS(self::W, $a); }
	private function val($el, $name) { $k = $this->kid($el, $name); return $k ? $this->at($k, 'val') : ''; }
	private function on($e) { return !in_array($this->at($e, 'val'), ['0', 'false', 'off'], true); }
	private function dropKids($el, array $names) { if ($el) foreach (iterator_to_array($el->childNodes, false) as $c) if ($c->nodeType === XML_ELEMENT_NODE && in_array($c->localName, $names, true)) $el->removeChild($c); }
	private function el($n, array $a = []) { $e = $this->doc->createElementNS(self::W, 'w:' . $n); foreach ($a as $k => $v) $e->setAttributeNS(self::W, 'w:' . $k, (string) $v); return $e; }

	/** sisipkan anak pada urutan yang benar menurut skema, menggantikan yang senama */
	private function put($parent, $child, array $order) {
		$this->dropKids($parent, [$child->localName]); $i = array_search($child->localName, $order, true); $at = null;
		foreach ($parent->childNodes as $c) { if ($c->nodeType !== XML_ELEMENT_NODE) continue; $j = array_search($c->localName, $order, true); if ($j !== false && $j > $i) { $at = $c; break; } }
		$parent->insertBefore($child, $at);
	}
	private function setJc($pPr, $v) { $pPr = $pPr ? $pPr->cloneNode(true) : $this->el('pPr'); $this->put($pPr, $this->el('jc', ['val' => $v]), self::PPR_ORDER); return $pPr; }
	private function keepNext($p) { $pp = $this->kid($p, 'pPr'); if (!$pp) { $pp = $this->el('pPr'); $p->insertBefore($pp, $p->firstChild); } $this->put($pp, $this->el('keepNext'), self::PPR_ORDER); }

	/** paragraf pemisah kecil sesudah tabel */
	private function gap() {
		$p = $this->el('p'); $pp = $this->el('pPr'); $pp->appendChild($this->el('spacing', ['before' => 0, 'after' => 0, 'line' => 120, 'lineRule' => 'exact'])); $pp->appendChild($this->el('ind', ['left' => 0, 'firstLine' => 0]));
		$r = $this->el('rPr'); $r->appendChild($this->el('sz', ['val' => 8])); $pp->appendChild($r); $p->appendChild($pp); return $p;
	}

	private function mainRun($p) { $b = null; $n = -1; foreach ($this->q('.//w:r[w:t]', $p) as $r) { if (!$this->owns($p, $r)) continue; $l = mb_strlen($r->textContent); if ($l > $n) { $n = $l; $b = $r; } } return $b; }
	private function firstRun($p) { foreach ($this->q('.//w:r[w:t]', $p) as $r) if ($this->owns($p, $r) && trim($r->textContent) !== '') return $r; return null; }

	/** buang $n karakter pertama */
	private function dropTok(array $tok, $n) {
		$o = [];
		foreach ($tok as $t) {
			if ($n > 0) {
				if ($t['k'] === 't') { $l = mb_strlen($t['t']); if ($l <= $n) { $n -= $l; continue; } $t['t'] = mb_substr($t['t'], $n); $n = 0; }
				elseif ($t['k'] === 'tab' || $t['k'] === 'br') { $n--; continue; }
				elseif ($t['k'] === 'link') { $l = 0; foreach ($t['c'] as $c) $l += $c['k'] === 't' ? mb_strlen($c['t']) : 0; $t['c'] = $this->dropTok($t['c'], $n); $n = max(0, $n - $l); if (!$t['c']) continue; }
			}
			$o[] = $t;
		}
		return $o;
	}
	private function norm($s) { return trim(preg_replace('/[\s\x{00A0}\x{2002}-\x{200B}\x{2060}\x{FEFF}]+/u', ' ', (string) $s)); }
	private function chars($s, $bytes) { return mb_strlen(substr($s, 0, $bytes)); }
	private function isUpper($s) { $l = preg_replace('/[^\p{L}]/u', '', $s); return mb_strlen($l) > 3 && $l === mb_strtoupper($l); }
}
