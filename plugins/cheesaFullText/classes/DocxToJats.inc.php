<?php

/**
 * @file plugins/generic/cheesaFullText/classes/DocxToJats.inc.php
 *
 * Konverter sederhana DOCX -> JATS XML (tanpa library luar).
 * Membaca word/document.xml dari berkas .docx dan memetakan:
 *   - Heading 1..3           -> <sec><title>
 *   - paragraf biasa         -> <p> (bold/italic/sup/sub, line break)
 *   - daftar (numbered/bullet) -> <list list-type="order|bullet"><list-item><p>
 *   - tabel                  -> <table-wrap><table>...
 *   - gambar                 -> <fig><graphic xlink:href="namafile">
 *   - heading "References/Daftar Pustaka" -> <ref-list> dengan tiap paragraf jadi <ref>
 *
 * convert() mengembalikan: ['xml'=>string, 'images'=>[namafile=>bytes], 'title'=>string]
 * atau null bila gagal.
 */

class DocxToJats {

	const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
	const A = 'http://schemas.openxmlformats.org/drawingml/2006/main';
	const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
	const XLINK = 'http://www.w3.org/1999/xlink';
	const M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
	const MML = 'http://www.w3.org/1998/Math/MathML';

	private $zip;
	private $rels = [];        // rId => target (mis. media/image1.png)
	private $links = [];       // rId => URL hyperlink eksternal
	private $styleLevel = [];  // styleId => 1..3 (heading)
	private $styleList = [];   // styleId => 'order' | 'bullet' (style daftar)
	private $numType = [];     // numId => 'order' | 'bullet'
	private $out;              // DOMDocument keluaran
	private $images = [];      // namafile => bytes
	private $title = '';

	/** @return array|null */
	public function convert($docxPath) {
		if (!class_exists('ZipArchive')) return null;
		$zip = new ZipArchive();
		if ($zip->open($docxPath) !== true) return null;
		$this->zip = $zip;

		$docXml = $zip->getFromName('word/document.xml');
		if ($docXml === false) { $zip->close(); return null; }

		$this->rels = $this->readRels($zip->getFromName('word/_rels/document.xml.rels'));
		$this->numType = $this->readNumbering($zip->getFromName('word/numbering.xml'));
		$this->readStyles($zip->getFromName('word/styles.xml')); // mengisi styleLevel + styleList

		$doc = new DOMDocument();
		$prev = libxml_use_internal_errors(true);
		$okLoad = $doc->loadXML($docXml);
		libxml_clear_errors(); libxml_use_internal_errors($prev);
		if (!$okLoad) { $zip->close(); return null; }

		$body = $this->first($doc->documentElement, 'body');
		if (!$body) { $zip->close(); return null; }

		$this->out = new DOMDocument('1.0', 'UTF-8');
		$this->out->formatOutput = false;
		$article = $this->out->createElement('article');
		$article->setAttribute('xmlns:xlink', self::XLINK);
		$article->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:mml', self::MML);
		$jbody = $this->out->createElement('body');
		$article->appendChild($jbody);
		$this->out->appendChild($article);

		$stack = [];                 // [ ['level'=>int, 'el'=>DOMElement], ... ]
		$refList = null;             // DOMElement <ref-list> aktif, atau null
		$list = null; $listType = null; // list yang sedang dikumpulkan

		$parentNow = function () use (&$stack, $jbody) {
			return $stack ? end($stack)['el'] : $jbody;
		};
		$flushList = function () use (&$list, &$listType, &$parentNow) {
			if ($list) { $parentNow()->appendChild($list); $list = null; $listType = null; }
		};

		foreach ($this->blockNodes($body) as $node) {
			$ln = $node->localName;
			if ($ln === 'p') {
				$info = $this->paragraph($node);
				if ($refList && $info['heading'] > 0 && $info['guessed'] && !$this->isBackMatterTitle($info['text'])) $info['heading'] = 0; // "1. Smith..." di daftar pustaka bukan judul
				if ($info['heading'] > 0) {
					$flushList();
					$refList = null;
					$lvl = $info['heading'];
					while ($stack && end($stack)['level'] >= $lvl) array_pop($stack);
					$titleText = $this->norm($info['text']);
					if ($this->title === '' && $lvl === 1) $this->title = $titleText;
					if (preg_match('/^(?:\d+(?:\.\d+)*\.?\s+)?(references|bibliography|daftar\s*pustaka|referensi|literature\s+cited)\b/i', $titleText)) {
						$rl = $this->out->createElement('ref-list');
						$t = $this->out->createElement('title'); $t->appendChild($this->out->createTextNode($titleText)); $rl->appendChild($t);
						($stack ? end($stack)['el'] : $jbody)->appendChild($rl);
						$refList = $rl;
						// jangan push ke stack: paragraf berikut jadi <ref>
					} else {
						$sec = $this->out->createElement('sec');
						$t = $this->out->createElement('title');
						$this->appendRuns($t, $this->normRuns($info['runs']));
						$sec->appendChild($t);
						($stack ? end($stack)['el'] : $jbody)->appendChild($sec);
						$stack[] = ['level' => $lvl, 'el' => $sec];
					}
					continue;
				}
				if (!empty($info['images'])) {
					$flushList();
					foreach ($info['images'] as $img) {
						$fig = $this->out->createElement('fig');
						if (trim($info['text']) !== '') {
							$cap = $this->out->createElement('caption');
							$p = $this->out->createElement('p'); $this->appendRuns($p, $info['runs']); $cap->appendChild($p);
							$fig->appendChild($cap);
						}
						$g = $this->out->createElement('graphic');
						$g->setAttributeNS(self::XLINK, 'xlink:href', $img);
						$fig->appendChild($g);
						$parentNow()->appendChild($fig);
					}
					continue;
				}
				if ($info['list'] !== null && !$refList) {
					$type = $info['list'];
					if ($list && $listType !== $type) $flushList();
					if (!$list) { $list = $this->out->createElement('list'); $list->setAttribute('list-type', $type); $listType = $type; }
					$li = $this->out->createElement('list-item');
					$p = $this->out->createElement('p'); $this->appendRuns($p, $info['runs']); $li->appendChild($p);
					$list->appendChild($li);
					continue;
				}
				// rumus berdiri sendiri (boleh disertai nomor "(1)" / "(Equation 1)")
				if ($info['math'] && !$refList) {
					$forms = $this->formulas($info['runs'], false);
					if ($forms) { $flushList(); foreach ($forms as $f) $parentNow()->appendChild($f); continue; }
				}
				// paragraf biasa
				$flushList();
				if ($this->norm($info['text']) === '' && !$info['math']) continue; // paragraf kosong (termasuk yang hanya berisi spasi tak terlihat)
				if ($refList) {
					$ref = $this->out->createElement('ref');
					$runs = $info['runs'];
					// nomor rujukan yang diketik ("[1]", "1.", "1)") jadi <label>, supaya tidak dobel dengan nomor otomatis
					if (preg_match('/^\s*(\[\d+\]|\d+[.)])\s*/u', $info['text'], $lm)) {
						$lab = $this->out->createElement('label'); $lab->appendChild($this->out->createTextNode(trim($lm[1]))); $ref->appendChild($lab);
						$runs = $this->dropPrefix($runs, mb_strlen($lm[0]));
					}
					$mc = $this->out->createElement('mixed-citation'); $this->appendRuns($mc, $runs); $ref->appendChild($mc);
					$refList->appendChild($ref);
				} else {
					$p = $this->out->createElement('p'); $this->appendRuns($p, $info['runs']);
					$parentNow()->appendChild($p);
				}
			} elseif ($ln === 'tbl') {
				$flushList();
				$refList = null;
				$eq = $this->equationTable($node);
				if ($eq !== null) { foreach ($eq as $f) $parentNow()->appendChild($f); continue; }
				$tw = $this->tableWrap($node);
				if ($tw) $parentNow()->appendChild($tw);
			}
		}
		$flushList();
		$zip->close();

		$this->dropEmptySections($jbody);
		$this->attachCaptions($jbody);

		$xml = $this->out->saveXML();
		return ['xml' => $xml, 'images' => $this->images, 'title' => $this->title];
	}

	/** Buang <sec> yang isinya hanya <title> (mis. heading judul di awal). */
	/**
	 * Paragraf keterangan "Figure 1. ..." / "Table 2. ..." yang berdiri sendiri dipasangkan ke gambar/tabel di sebelahnya
	 * (gambar: keterangan sesudah atau sebelum; tabel: keterangan sebelum atau sesudah) sebagai <label> + <caption>.
	 */
	private function attachCaptions($root) {
		$xp = new DOMXPath($this->out);
		foreach (['fig' => '(?:Fig(?:ure)?\.?|Gambar)', 'table-wrap' => '(?:Table|Tabel)'] as $tag => $word) {
			$order = $tag === 'fig' ? ['nextSibling', 'previousSibling'] : ['previousSibling', 'nextSibling'];
			foreach (iterator_to_array($xp->query('//' . $tag)) as $el) {
				if ($xp->query('caption|label', $el)->length) continue;
				foreach ($order as $dir) {
					$p = $el->$dir;
					while ($p && $p->nodeType !== XML_ELEMENT_NODE) $p = $p->$dir;
					if (!$p || $p->nodeName !== 'p') continue;
					$txt = $p->textContent;
					if (!preg_match('/^\s*(' . $word . '\s*\d+[a-z]?)\s*(?:[.:]\s*|\s+(?=\p{Lu}))/u', $txt, $m)) continue;
					if (mb_strlen($txt) > 1500) continue;
					$lab = $this->out->createElement('label'); $lab->appendChild($this->out->createTextNode(preg_replace('/\s+/', ' ', $m[1]) . '.'));
					$this->dropTextPrefix($p, mb_strlen($m[0]));
					$cap = $this->out->createElement('caption');
					$cp = $this->out->createElement('p');
					while ($p->firstChild) $cp->appendChild($p->firstChild);
					$cap->appendChild($cp);
					$first = $el->firstChild;
					$el->insertBefore($lab, $first); $el->insertBefore($cap, $first);
					$p->parentNode->removeChild($p);
					break;
				}
			}
		}
	}

	private function dropTextPrefix($node, $n) {
		$walk = function ($nd) use (&$walk, &$n) {
			foreach (iterator_to_array($nd->childNodes) as $c) {
				if ($n <= 0) return;
				if ($c->nodeType === XML_TEXT_NODE) {
					$len = mb_strlen($c->nodeValue);
					if ($len <= $n) { $n -= $len; $c->parentNode->removeChild($c); }
					else { $c->nodeValue = mb_substr($c->nodeValue, $n); $n = 0; }
				} elseif ($c->nodeType === XML_ELEMENT_NODE) {
					$walk($c);
					if (trim($c->textContent) === '' && !$c->getElementsByTagName('*')->length && $c->nodeName !== 'break') $c->parentNode->removeChild($c);
				}
			}
		};
		$walk($node);
	}

	private function dropEmptySections($root) {
		$secs = [];
		foreach ($root->getElementsByTagName('sec') as $s) $secs[] = $s;
		for ($i = count($secs) - 1; $i >= 0; $i--) {
			$sec = $secs[$i]; $hasContent = false;
			foreach ($sec->childNodes as $c) {
				if ($c->nodeType === XML_ELEMENT_NODE && $c->localName !== 'title' && $c->localName !== 'label') { $hasContent = true; break; }
			}
			if (!$hasContent && $sec->parentNode) $sec->parentNode->removeChild($sec);
		}
	}

	/* ------------------------------------------------------------------ paragraf & runs */

	private function paragraph($p) {
		$heading = 0; $listType = null; $styleId = '';
		$pPr = $this->first($p, 'pPr');
		if ($pPr) {
			$ps = $this->first($pPr, 'pStyle');
			if ($ps) {
				$styleId = $ps->getAttributeNS(self::W, 'val');
				if (isset($this->styleLevel[$styleId])) $heading = $this->styleLevel[$styleId];
			}
			$numPr = $this->first($pPr, 'numPr');
			if ($numPr) {
				$numId = $this->first($numPr, 'numId');
				$nid = $numId ? $numId->getAttributeNS(self::W, 'val') : '';
				$listType = ($nid !== '' && isset($this->numType[$nid])) ? $this->numType[$nid] : 'bullet';
			}
			// daftar via style (mis. "List Bullet"/"List Number") — penomoran ada di definisi style
			if ($listType === null && $styleId !== '' && isset($this->styleList[$styleId])) $listType = $this->styleList[$styleId];
			// tingkat kerangka (outline level) langsung di paragraf
			if (!$heading) {
				$ol = $this->first($pPr, 'outlineLvl');
				$ov = $ol ? (int) $ol->getAttributeNS(self::W, 'val') : 9;
				if ($ol && $ol->parentNode === $pPr && $ov >= 0 && $ov <= 2) $heading = $ov + 1;
			}
		}
		$runs = []; $text = ''; $images = [];
		$this->collectRuns($p, $runs, $text, $images);

		// Judul bagian yang diketik sebagai paragraf biasa ("1. Introduction", "2.1 Simulation basis", "Conclusion")
		$guessed = false;
		if (!$heading && !$images && !array_filter($runs, function ($r) { return isset($r['math']); })) {
			$g = $this->guessHeading($text, $listType !== null);
			if ($g) { $heading = $g; $guessed = true; $listType = null; }
		}
		$math = false; foreach ($runs as $r) if (isset($r['math'])) { $math = true; break; }
		return ['heading' => $heading, 'guessed' => $guessed, 'list' => $listType, 'runs' => $runs, 'text' => $text, 'images' => $images, 'math' => $math];
	}

	/**
	 * Kumpulkan teks dari paragraf, termasuk yang ada di dalam content control (w:sdt — dipakai Mendeley Cite),
	 * field sederhana (w:fldSimple — dipakai Zotero/Mendeley lama), hyperlink, tracked insertion, smartTag, customXml.
	 * Teks yang dihapus (w:del) dan kode field (w:instrText) tidak ikut.
	 */
	private function collectRuns($node, array &$runs, &$text, array &$images) {
		foreach ($node->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE) continue;
			$ln = $c->localName;
			if ($c->namespaceURI === self::M) {
				if ($ln === 'oMathPara') { foreach ($c->childNodes as $om) if ($om->nodeType === XML_ELEMENT_NODE && $om->localName === 'oMath') $runs[] = ['math' => $om, 'display' => true]; }
				elseif ($ln === 'oMath') $runs[] = ['math' => $c, 'display' => false];
				continue;
			}
			if ($c->namespaceURI !== self::W) {
				// mc:AlternateContent -> ambil isi mc:Choice pertama saja (Fallback biasanya salinan yang sama)
				if ($ln === 'AlternateContent') {
					foreach ($c->childNodes as $alt) if ($alt->nodeType === XML_ELEMENT_NODE && $alt->localName === 'Choice') { $this->collectRuns($alt, $runs, $text, $images); break; }
				}
				continue;
			}
			switch ($ln) {
				case 'r':
					$this->collectRun($c, $runs, $text, $images);
					break;
				case 'sdt':
					$sc = $this->first($c, 'sdtContent');
					if ($sc && $sc->parentNode === $c) $this->collectRuns($sc, $runs, $text, $images);
					break;
				case 'hyperlink':
					if ($this->isBadgeLink($c->getAttributeNS(self::R, 'id'))) break;   // logo Crossmark bertaut
					$this->collectRuns($c, $runs, $text, $images);
					break;
				case 'fldSimple': case 'ins': case 'moveTo': case 'smartTag':
				case 'customXml': case 'dir': case 'bdo': case 'sdtContent':
					$this->collectRuns($c, $runs, $text, $images);
					break;
				// del, moveFrom, pPr, bookmarkStart, proofErr, dll. diabaikan
			}
		}
	}

	private function collectRun($r, array &$runs, &$text, array &$images) {
		$fmt = $this->runFormat($r);
		foreach ($r->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE) continue;
			$ln = $c->localName;
			if ($c->namespaceURI !== self::W) {
				if ($ln === 'AlternateContent') {
					foreach ($c->childNodes as $alt) if ($alt->nodeType === XML_ELEMENT_NODE && $alt->localName === 'Choice') {
						foreach ($alt->getElementsByTagNameNS(self::W, 'drawing') as $d) { $img = $this->extractImage($d); if ($img) $images[] = $img; }
						break;
					}
				}
				continue;
			}
			if ($ln === 't') { $runs[] = ['t' => $c->textContent, 'f' => $fmt]; $text .= $c->textContent; }
			elseif ($ln === 'br' || $ln === 'cr') { $type = $c->getAttributeNS(self::W, 'type'); if ($type !== 'page' && $type !== 'column') $runs[] = ['br' => true]; else { $runs[] = ['t' => ' ', 'f' => $fmt]; $text .= ' '; } }
			elseif ($ln === 'tab' || $ln === 'ptab') { $runs[] = ['t' => ' ', 'f' => $fmt]; $text .= ' '; }
			elseif ($ln === 'noBreakHyphen') { $runs[] = ['t' => '-', 'f' => $fmt]; $text .= '-'; }
			elseif ($ln === 'sym') {
				$ch = $c->getAttributeNS(self::W, 'char');
				if (preg_match('/^[0-9A-Fa-f]{4}$/', $ch)) {
					$cp = hexdec($ch); if ($cp >= 0xF000) $cp -= 0xF000; // font simbol memetakan ke area pribadi
					if ($cp >= 0x20) { $s = mb_chr($cp, 'UTF-8'); $runs[] = ['t' => $s, 'f' => $fmt]; $text .= $s; }
				}
			}
			elseif ($ln === 'drawing' || $ln === 'pict' || $ln === 'object') {
				$img = $this->extractImage($c); if ($img) $images[] = $img;
			}
		}
	}

	const BACK_TITLES = '(?:abstract|abstrak|introduction|pendahuluan|methods?|methodology|materials?\s+and\s+methods?|research\s+methods?|metode(?:\s+penelitian)?|results?|results?\s+and\s+discussions?|discussions?|hasil(?:\s+dan\s+pembahasan)?|pembahasan|conclusions?|conclusions?\s+and\s+(?:recommendations?|suggestions?)|kesimpulan(?:\s+dan\s+saran)?|simpulan|penutup|acknowledge?ments?|ucapan\s+terima\s+kasih|references|bibliography|daftar\s+pustaka|referensi|literature\s+cited|appendix|appendices|lampiran|nomenclature|abbreviations?|ai\s+usage\s+statement|declaration\s+of\s+(?:competing\s+interests?|generative\s+ai.*)|conflicts?\s+of\s+interests?|competing\s+interests?|credit\s+authorship(?:\s+contribution)?\s+statement|author\s+contributions?|authors?\'?\s+contributions?|data\s+availability(?:\s+statement)?|funding|ethics(?:\s+statement)?|ethical\s+approval)';

	private function isBackMatterTitle($text) {
		$t = rtrim($this->norm($text), ' :');
		return (bool) preg_match('/^(?:\d+(?:\.\d+)*\.?\s+)?' . self::BACK_TITLES . '$/iu', $t);
	}

	/**
	 * Tebak judul bagian dari teks paragraf (untuk naskah yang tidak memakai style Heading).
	 * @return int 0 bila bukan judul, atau tingkat 1..3
	 */
	private function guessHeading($text, $isList) {
		$t = rtrim($this->norm($text), ' :');
		if ($t === '' || mb_strlen($t) > 120) return 0;
		// judul bagian standar tanpa nomor
		if (preg_match('/^' . self::BACK_TITLES . '$/iu', $t)) return 1;
		if ($isList) return 0;
		// judul bernomor: 1. / 2.1 / 2.1.1 / II. / A.
		if (preg_match('/^(\d+(?:\.\d+){0,2})\.?\s+(\S.*)$/u', $t, $m)) {
			$words = preg_split('/\s+/u', $m[2]);
			if (count($words) > 14) return 0;
			if (preg_match('/[.;,]$/u', $m[2])) return 0;              // kalimat biasa, bukan judul
			if (!preg_match('/^[\p{Lu}\p{N}]/u', $m[2])) return 0;     // judul diawali huruf besar
			if ((int) explode('.', $m[1])[0] > 30) return 0;           // angka besar: kemungkinan data, bukan nomor bab
			return min(3, substr_count($m[1], '.') + 1);
		}
		return 0;
	}

	/** Buang $n karakter pertama dari rangkaian runs */
	private function dropPrefix(array $runs, $n) {
		$out = [];
		foreach ($runs as $r) {
			if ($n > 0 && isset($r['t'])) {
				$len = mb_strlen($r['t']);
				if ($len <= $n) { $n -= $len; continue; }
				$r['t'] = mb_substr($r['t'], $n); $n = 0;
			}
			$out[] = $r;
		}
		return $out;
	}

	/** Rapikan spasi (tab/spasi ganda dari penomoran manual) */
	private function norm($s) {
		return trim(preg_replace('/[\s\x{00A0}\x{2002}-\x{200B}\x{2060}\x{FEFF}]+/u', ' ', (string) $s));
	}

	private function normRuns(array $runs) {
		$out = []; $prevSpace = true;
		foreach ($runs as $r) {
			if (!empty($r['br'])) continue;
			$t = preg_replace('/[\s\x{00A0}\x{2002}-\x{200B}\x{2060}\x{FEFF}]+/u', ' ', (string) ($r['t'] ?? ''));
			if ($prevSpace) $t = ltrim($t);
			if ($t === '') continue;
			$prevSpace = substr($t, -1) === ' ';
			$f = $r['f'] ?? []; unset($f['b']); // judul sudah tebal
			$out[] = ['t' => $t, 'f' => $f];
		}
		if ($out) { $last = count($out) - 1; $out[$last]['t'] = rtrim($out[$last]['t']); }
		return $out;
	}

	/** Anak blok dari body/sel: p dan tbl, termasuk yang dibungkus content control (w:sdt) atau customXml */
	private function blockNodes($el) {
		$out = [];
		foreach ($this->childrenNs($el, self::W) as $c) {
			$ln = $c->localName;
			if ($ln === 'p' || $ln === 'tbl') $out[] = $c;
			elseif ($ln === 'sdt') { $sc = $this->first($c, 'sdtContent'); if ($sc && $sc->parentNode === $c) foreach ($this->blockNodes($sc) as $x) $out[] = $x; }
			elseif ($ln === 'customXml' || $ln === 'ins' || $ln === 'moveTo') foreach ($this->blockNodes($c) as $x) $out[] = $x;
		}
		return $out;
	}

	private function runFormat($r) {
		$f = [];
		$rPr = $this->first($r, 'rPr');
		if (!$rPr) return $f;
		foreach ($this->childrenNs($rPr, self::W) as $n) {
			switch ($n->localName) {
				case 'b': if ($this->onoff($n)) $f['b'] = true; break;
				case 'i': if ($this->onoff($n)) $f['i'] = true; break;
				case 'vertAlign':
					$v = $n->getAttributeNS(self::W, 'val');
					if ($v === 'superscript') $f['sup'] = true; elseif ($v === 'subscript') $f['sub'] = true;
					break;
			}
		}
		return $f;
	}

	private function onoff($n) {
		$v = $n->getAttributeNS(self::W, 'val');
		return ($v === '' || $v === '1' || $v === 'true' || $v === 'on');
	}

	/** Tambahkan runs ke elemen JATS (teks + bold/italic/sup/sub + break). */
	private function appendRuns($parent, array $runs) {
		foreach ($runs as $run) {
			if (!empty($run['br'])) { $parent->appendChild($this->out->createElement('break')); continue; }
			if (isset($run['math'])) {
				$f = $this->out->createElement(!empty($run['display']) ? 'disp-formula' : 'inline-formula');
				$f->appendChild($this->omml($run['math']));
				$parent->appendChild($f);
				continue;
			}
			$t = $run['t'] ?? ''; if ($t === '') continue;
			$node = $this->out->createTextNode($t);
			$f = $run['f'] ?? [];
			if (!empty($f['sup'])) $node = $this->wrapEl('sup', $node);
			if (!empty($f['sub'])) $node = $this->wrapEl('sub', $node);
			if (!empty($f['i'])) $node = $this->wrapEl('italic', $node);
			if (!empty($f['b'])) $node = $this->wrapEl('bold', $node);
			$parent->appendChild($node);
		}
	}

	private function wrapEl($name, $child) {
		$e = $this->out->createElement($name); $e->appendChild($child); return $e;
	}


	/* ------------------------------------------------------------------ rumus */

	/**
	 * Runs berisi rumus + (opsional) nomor -> daftar <disp-formula>. null bila ada teks lain (rumus di tengah kalimat).
	 * $force: anggap rumus tampil (display) walau ditulis inline (dipakai untuk tabel tata letak rumus).
	 */
	private function formulas(array $runs, $force) {
		$maths = []; $text = ''; $display = $force;
		foreach ($runs as $r) {
			if (isset($r['math'])) { $maths[] = $r['math']; if (!empty($r['display'])) $display = true; }
			elseif (isset($r['t'])) $text .= $r['t'];
		}
		if (!$maths) return null;
		$label = $this->formulaLabel($text);
		if ($label === null) return null;
		// paragraf yang isinya hanya rumus (dengan/ tanpa nomor) ditampilkan sebagai rumus blok
		$out = [];
		foreach ($maths as $i => $m) {
			$f = $this->out->createElement('disp-formula');
			if ($label !== '' && $i === count($maths) - 1) { $l = $this->out->createElement('label'); $l->appendChild($this->out->createTextNode($label)); $f->appendChild($l); }
			$f->appendChild($this->omml($m));
			$out[] = $f;
		}
		return $out;
	}

	/** '' bila tidak ada nomor, string nomor bila teksnya hanya nomor rumus (+ titik pengisi), null bila teks biasa */
	private function formulaLabel($text) {
		$t = trim(preg_replace('/[\s\x{00A0}.…·•_\-–]+/u', ' ', $text));
		$t = preg_replace('/\s+/', ' ', $t);
		if ($t === '' || $t === ',') return '';
		if (preg_match('/^\(?\s*((?:eq(?:uation)?|pers(?:amaan)?)\s*)?(\d+[a-z]?)\s*\)?\s*,?$/iu', $t, $m)) {
			return '(' . ($m[1] !== '' ? ucfirst(strtolower(rtrim($m[1]))) . ' ' : '') . $m[2] . ')';
		}
		return null;
	}

	/** Tabel tata letak rumus (sel rumus + sel nomor) -> daftar <disp-formula>; null bila tabel biasa */
	private function equationTable($tbl) {
		$rows = []; $anyMath = false;
		foreach ($this->childrenNs($tbl, self::W) as $tr) {
			if ($tr->localName !== 'tr') continue;
			$runs = []; $cells = 0;
			foreach ($this->childrenNs($tr, self::W) as $tc) {
				if ($tc->localName !== 'tc') continue;
				$cells++;
				foreach ($this->blockNodes($tc) as $cp) {
					if ($cp->localName !== 'p') return null;   // tabel di dalam tabel: bukan tata letak rumus
					$info = $this->paragraph($cp);
					if ($info['images']) return null;
					foreach ($info['runs'] as $r) if (!isset($r['br'])) $runs[] = $r;
					$runs[] = ['t' => ' '];
				}
			}
			if ($cells > 4) return null;
			$rows[] = $runs;
			foreach ($runs as $r) if (isset($r['math'])) $anyMath = true;
		}
		if (!$anyMath) return null;
		$out = [];
		foreach ($rows as $runs) {
			$hasMath = false; $txt = '';
			foreach ($runs as $r) { if (isset($r['math'])) $hasMath = true; elseif (isset($r['t'])) $txt .= $r['t']; }
			if (!$hasMath) { if ($this->formulaLabel($txt) === '') continue; return null; }
			$f = $this->formulas($runs, true);
			if ($f === null) return null;
			foreach ($f as $x) $out[] = $x;
		}
		return $out;
	}

	/** OMML (m:oMath) -> MathML <mml:math> */
	private function omml($om) {
		$math = $this->mml('math');
		$kids = $this->mKids($om);
		$row = count($kids) === 1 ? $kids[0] : $this->mrow($kids);
		if ($row) $math->appendChild($row);
		return $math;
	}

	private function mml($name, $text = null) {
		$e = $this->out->createElementNS(self::MML, 'mml:' . $name);
		if ($text !== null) $e->appendChild($this->out->createTextNode($text));
		return $e;
	}

	private function mrow(array $kids) {
		$r = $this->mml('mrow'); foreach ($kids as $k) $r->appendChild($k); return $r;
	}

	/** anak OMML (m:e, m:num, ...) -> satu node MathML */
	private function mArg($parent, $name) {
		$el = null;
		foreach ($parent->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $name && $c->namespaceURI === self::M) { $el = $c; break; }
		$kids = $el ? $this->mKids($el) : [];
		return count($kids) === 1 ? $kids[0] : $this->mrow($kids);
	}

	private function mProp($el, $prName, $prop, $default = null) {
		foreach ($el->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $prName) {
			foreach ($c->childNodes as $p) if ($p->nodeType === XML_ELEMENT_NODE && $p->localName === $prop) {
				$v = $p->getAttributeNS(self::M, 'val');
				return $v === '' && !$p->hasAttributeNS(self::M, 'val') ? 'on' : $v;
			}
		}
		return $default;
	}

	private function mKids($el) {
		$out = [];
		foreach ($el->childNodes as $c) {
			if ($c->nodeType !== XML_ELEMENT_NODE) continue;
			foreach ($this->mNode($c) as $n) $out[] = $n;
		}
		return $out;
	}

	private function mo($ch) { $o = $this->mml('mo', $ch); return $o; }

	/** @return DOMElement[] */
	private function mNode($c) {
		$ln = $c->localName;
		if ($c->namespaceURI === self::W) {
			if ($ln === 'r') { $t = ''; foreach ($c->getElementsByTagNameNS(self::W, 't') as $x) $t .= $x->textContent; return $t !== '' ? [$this->mml('mtext', $t)] : []; }
			if (in_array($ln, ['ins', 'smartTag', 'customXml', 'sdt', 'sdtContent'], true)) return $this->mKids($c);
			return [];
		}
		if ($c->namespaceURI !== self::M) {
			if ($ln === 'AlternateContent') foreach ($c->childNodes as $a) if ($a->nodeType === XML_ELEMENT_NODE && $a->localName === 'Choice') return $this->mKids($a);
			return [];
		}
		switch ($ln) {
			case 'r': return $this->mRun($c);
			case 'oMath': case 'e': case 'num': case 'den': case 'sub': case 'sup': case 'deg': case 'fName': case 'lim':
				$k = $this->mKids($c); return $k ? [count($k) === 1 ? $k[0] : $this->mrow($k)] : [];
			case 'oMathPara':
				return $this->mKids($c);
			case 'f':
				$type = $this->mProp($c, 'fPr', 'type', 'bar');
				$num = $this->mArg($c, 'num'); $den = $this->mArg($c, 'den');
				if ($type === 'lin') return [$this->mrow([$num, $this->mo('/'), $den])];
				if ($type === 'skw') return [$this->mrow([$num, $this->mo('⁄'), $den])];
				$fr = $this->mml('mfrac'); $fr->appendChild($num); $fr->appendChild($den);
				if ($type === 'noBar') $fr->setAttribute('linethickness', '0');
				return [$fr];
			case 'sSub': $x = $this->mml('msub'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mArg($c, 'sub')); return [$x];
			case 'sSup': $x = $this->mml('msup'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mArg($c, 'sup')); return [$x];
			case 'sSubSup': $x = $this->mml('msubsup'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mArg($c, 'sub')); $x->appendChild($this->mArg($c, 'sup')); return [$x];
			case 'sPre':
				$x = $this->mml('mmultiscripts'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mml('mprescripts'));
				$x->appendChild($this->mArg($c, 'sub')); $x->appendChild($this->mArg($c, 'sup')); return [$x];
			case 'rad':
				$hide = $this->mProp($c, 'radPr', 'degHide', 'off');
				$deg = $this->mArg($c, 'deg');
				if (in_array($hide, ['on', '1', 'true'], true) || !$deg->hasChildNodes()) { $x = $this->mml('msqrt'); $x->appendChild($this->mArg($c, 'e')); return [$x]; }
				$x = $this->mml('mroot'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($deg); return [$x];
			case 'd':
				$beg = $this->mProp($c, 'dPr', 'begChr', '('); $end = $this->mProp($c, 'dPr', 'endChr', ')'); $sep = $this->mProp($c, 'dPr', 'sepChr', '|');
				$parts = [];
				if ($beg !== '' && $beg !== 'on') $parts[] = $this->mo($beg);
				$first = true;
				foreach ($c->childNodes as $e) if ($e->nodeType === XML_ELEMENT_NODE && $e->localName === 'e') {
					if (!$first) $parts[] = $this->mo($sep); $first = false;
					foreach ($this->mNode($e) as $n) $parts[] = $n;
				}
				if ($end !== '' && $end !== 'on') $parts[] = $this->mo($end);
				return [$this->mrow($parts)];
			case 'nary':
				$chr = $this->mProp($c, 'naryPr', 'chr', '∫');
				$loc = $this->mProp($c, 'naryPr', 'limLoc', $chr === '∫' ? 'subSup' : 'undOvr');
				$subH = in_array($this->mProp($c, 'naryPr', 'subHide', 'off'), ['on', '1', 'true'], true);
				$supH = in_array($this->mProp($c, 'naryPr', 'supHide', 'off'), ['on', '1', 'true'], true);
				$op = $this->mo($chr); $op->setAttribute('largeop', 'true');
				$under = $loc === 'undOvr';
				if ($subH && $supH) $x = $op;
				elseif ($supH) { $x = $this->mml($under ? 'munder' : 'msub'); $x->appendChild($op); $x->appendChild($this->mArg($c, 'sub')); }
				elseif ($subH) { $x = $this->mml($under ? 'mover' : 'msup'); $x->appendChild($op); $x->appendChild($this->mArg($c, 'sup')); }
				else { $x = $this->mml($under ? 'munderover' : 'msubsup'); $x->appendChild($op); $x->appendChild($this->mArg($c, 'sub')); $x->appendChild($this->mArg($c, 'sup')); }
				return [$this->mrow([$x, $this->mArg($c, 'e')])];
			case 'func':
				return [$this->mrow([$this->mArg($c, 'fName'), $this->mo("\u{2061}"), $this->mArg($c, 'e')])];
			case 'acc':
				$x = $this->mml('mover'); $x->setAttribute('accent', 'true');
				$x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mo($this->mProp($c, 'accPr', 'chr', "\u{0302}"))); return [$x];
			case 'bar':
				$top = $this->mProp($c, 'barPr', 'pos', 'bot') === 'top';
				$x = $this->mml($top ? 'mover' : 'munder'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mo($top ? '¯' : '_'));
				if ($top) $x->setAttribute('accent', 'true');
				return [$x];
			case 'groupChr':
				$top = $this->mProp($c, 'groupChrPr', 'pos', 'bot') === 'top';
				$x = $this->mml($top ? 'mover' : 'munder'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mo($this->mProp($c, 'groupChrPr', 'chr', "\u{23DF}"))); return [$x];
			case 'limLow': $x = $this->mml('munder'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mArg($c, 'lim')); return [$x];
			case 'limUpp': $x = $this->mml('mover'); $x->appendChild($this->mArg($c, 'e')); $x->appendChild($this->mArg($c, 'lim')); return [$x];
			case 'eqArr':
				$t = $this->mml('mtable');
				foreach ($c->childNodes as $e) if ($e->nodeType === XML_ELEMENT_NODE && $e->localName === 'e') {
					$tr = $this->mml('mtr'); $td = $this->mml('mtd'); foreach ($this->mNode($e) as $n) $td->appendChild($n); $tr->appendChild($td); $t->appendChild($tr);
				}
				return [$t];
			case 'm':
				$t = $this->mml('mtable');
				foreach ($c->childNodes as $mr) if ($mr->nodeType === XML_ELEMENT_NODE && $mr->localName === 'mr') {
					$tr = $this->mml('mtr');
					foreach ($mr->childNodes as $e) if ($e->nodeType === XML_ELEMENT_NODE && $e->localName === 'e') { $td = $this->mml('mtd'); foreach ($this->mNode($e) as $n) $td->appendChild($n); $tr->appendChild($td); }
					$t->appendChild($tr);
				}
				return [$t];
			case 'borderBox':
				$x = $this->mml('menclose'); $x->setAttribute('notation', 'box'); $x->appendChild($this->mArg($c, 'e')); return [$x];
			case 'box': case 'phant':
				return [$this->mArg($c, 'e')];
			default:
				return []; // *Pr, ctrlPr, argPr, dll.
		}
	}

	/** m:r -> token MathML (mi / mn / mo / mtext) */
	private function mRun($r) {
		$t = '';
		foreach ($r->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === 't') $t .= $c->textContent;
		if ($t === '') return [];
		$plain = false; $normal = false;
		foreach ($r->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === 'rPr' && $c->namespaceURI === self::M) {
			foreach ($c->childNodes as $p) if ($p->nodeType === XML_ELEMENT_NODE) {
				if ($p->localName === 'nor') $normal = true;
				if ($p->localName === 'sty' && in_array($p->getAttributeNS(self::M, 'val'), ['p', 'b'], true)) $plain = true;
			}
		}
		if ($normal) return [$this->mml('mtext', $t)];
		$out = [];
		preg_match_all('/\d+(?:[.,]\d+)*|\p{L}+|\s+|./u', $t, $m);
		foreach ($m[0] as $tok) {
			if (trim($tok) === '') { if (mb_strlen($tok) > 0 && $out) { $sp = $this->mml('mspace'); $sp->setAttribute('width', '0.25em'); $out[] = $sp; } continue; }
			if (preg_match('/^\d/u', $tok)) $out[] = $this->mml('mn', $tok);
			elseif (preg_match('/^\p{L}/u', $tok)) {
				if ($plain || mb_strlen($tok) > 1 && preg_match('/^(sin|cos|tan|log|ln|exp|max|min|lim|sec|csc|cot|sinh|cosh|tanh)$/', $tok)) {
					$mi = $this->mml('mi', $tok); if (mb_strlen($tok) === 1) $mi->setAttribute('mathvariant', 'normal'); $out[] = $mi;
				} else foreach (preg_split('//u', $tok, -1, PREG_SPLIT_NO_EMPTY) as $ch) $out[] = $this->mml('mi', $ch);
			}
			else $out[] = $this->mo($tok);
		}
		return $out;
	}

	/* ------------------------------------------------------------------ gambar */

	/** tautan ke Crossmark / "Check for updates": logonya tidak ikut ditampilkan (plugin Crossmark OJS sudah menampilkannya) */
	private function isBadgeLink($rid) {
		$u = $rid && isset($this->links[$rid]) ? strtolower($this->links[$rid]) : '';
		return $u !== '' && (strpos($u, 'crossmark') !== false || strpos($u, 'crossref.org/dialog') !== false);
	}

	private function isBadgeImage($drawing) {
		foreach ($drawing->getElementsByTagName('*') as $e) {
			$ln = $e->localName;
			if ($ln === 'docPr' || $ln === 'cNvPr' || $ln === 'shape' || $ln === 'imagedata') {
				$t = strtolower($e->getAttribute('name') . ' ' . $e->getAttribute('descr') . ' ' . $e->getAttribute('title') . ' ' . $e->getAttribute('alt') . ' ' . $e->getAttributeNS('urn:schemas-microsoft-com:office:office', 'title'));
				if (preg_match('/crossmark|check\s*for\s*updates/', $t)) return true;
			}
			if ($ln === 'hlinkClick' && $this->isBadgeLink($e->getAttributeNS(self::R, 'id'))) return true;
		}
		return false;
	}

	private function extractImage($drawing) {
		if ($this->isBadgeImage($drawing)) return null;
		// cari a:blip r:embed, atau v:imagedata r:id (pict lama)
		$rid = '';
		foreach ($drawing->getElementsByTagNameNS(self::A, 'blip') as $b) { $rid = $b->getAttributeNS(self::R, 'embed'); if ($rid) break; }
		if (!$rid) {
			foreach ($drawing->getElementsByTagName('*') as $e) {
				$v = $e->getAttributeNS(self::R, 'id') ?: $e->getAttributeNS(self::R, 'embed');
				if ($v) { $rid = $v; break; }
			}
		}
		if (!$rid || empty($this->rels[$rid])) return null;
		$target = $this->rels[$rid]; // mis. media/image1.png
		$path = 'word/' . ltrim($target, '/');
		$bytes = $this->zip->getFromName($path);
		if ($bytes === false) return null;
		$name = basename($target);
		$this->images[$name] = $bytes;
		return $name;
	}

	/* ------------------------------------------------------------------ tabel */

	private function tableWrap($tbl) {
		$tw = $this->out->createElement('table-wrap');
		$table = $this->out->createElement('table');
		$tbody = $this->out->createElement('tbody');
		$any = false;
		foreach ($this->childrenNs($tbl, self::W) as $tr) {
			if ($tr->localName !== 'tr') continue;
			$row = $this->out->createElement('tr');
			foreach ($this->childrenNs($tr, self::W) as $tc) {
				if ($tc->localName !== 'tc') continue;
				$td = $this->out->createElement('td');
				foreach ($this->blockNodes($tc) as $cp) {
					if ($cp->localName === 'p') {
						$info = $this->paragraph($cp);
						if (trim($info['text']) !== '' || $info['math']) { $pp = $this->out->createElement('p'); $this->appendRuns($pp, $info['runs']); $td->appendChild($pp); }
						foreach ($info['images'] as $img) {
							$g = $this->out->createElement('inline-graphic'); $g->setAttributeNS(self::XLINK, 'xlink:href', $img);
							$pp = $this->out->createElement('p'); $pp->appendChild($g); $td->appendChild($pp);
						}
					}
				}
				$row->appendChild($td); $any = true;
			}
			$tbody->appendChild($row);
		}
		if (!$any) return null;
		$table->appendChild($tbody); $tw->appendChild($table);
		return $tw;
	}

	/* ------------------------------------------------------------------ baca metadata docx */

	private function readRels($xml) {
		$map = [];
		if (!$xml) return $map;
		$d = new DOMDocument();
		if (!@$d->loadXML($xml)) return $map;
		foreach ($d->getElementsByTagNameNS(self::REL, 'Relationship') as $r) {
			$type = $r->getAttribute('Type');
			if (strpos($type, '/image') !== false || strpos($r->getAttribute('Target'), 'media/') !== false) {
				$map[$r->getAttribute('Id')] = $r->getAttribute('Target');
			} elseif (strpos($type, '/hyperlink') !== false) {
				$this->links[$r->getAttribute('Id')] = $r->getAttribute('Target');
			}
		}
		return $map;
	}

	private function readStyles($xml) {
		$this->styleLevel = []; $this->styleList = [];
		if (!$xml) return;
		$d = new DOMDocument();
		if (!@$d->loadXML($xml)) return;
		$basedOn = []; $own = [];
		foreach ($d->getElementsByTagNameNS(self::W, 'style') as $s) {
			$id = $s->getAttributeNS(self::W, 'styleId');
			$nameEl = null; $bo = null; $ppr = null;
			foreach ($s->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE) {
				if ($c->localName === 'name') $nameEl = $c;
				elseif ($c->localName === 'basedOn') $bo = $c->getAttributeNS(self::W, 'val');
				elseif ($c->localName === 'pPr') $ppr = $c;
			}
			if ($bo) $basedOn[$id] = $bo;
			$name = $nameEl ? strtolower($nameEl->getAttributeNS(self::W, 'val')) : strtolower($id);
			// heading level: dari nama style, atau outline level di definisi style
			if (preg_match('/heading\s*([1-6])/', $name, $m) || preg_match('/heading([1-6])/', strtolower($id), $m)) {
				$lv = (int) $m[1]; if ($lv >= 1 && $lv <= 3) $own[$id] = $lv;
			} elseif ($ppr) {
				foreach ($ppr->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === 'outlineLvl') {
					$v = (int) $c->getAttributeNS(self::W, 'val'); if ($v >= 0 && $v <= 2) $own[$id] = $v + 1;
				}
			}
			// style daftar: numId pada definisi style -> tipe; atau dari nama
			$numId = '';
			foreach ($s->getElementsByTagNameNS(self::W, 'numId') as $n) { $numId = $n->getAttributeNS(self::W, 'val'); break; }
			if ($numId !== '' && isset($this->numType[$numId])) $this->styleList[$id] = $this->numType[$numId];
			elseif (strpos($name, 'list number') !== false || strpos($name, 'list continue') !== false) $this->styleList[$id] = 'order';
			elseif (strpos($name, 'list bullet') !== false) $this->styleList[$id] = 'bullet';
		}
		// style turunan (mis. "Judul Bab" basedOn Heading1) ikut dianggap judul
		foreach (array_keys($basedOn + $own) as $id) {
			$cur = $id; $seen = [];
			while ($cur !== null && !isset($seen[$cur])) {
				$seen[$cur] = true;
				if (isset($own[$cur])) { $this->styleLevel[$id] = $own[$cur]; break; }
				$cur = $basedOn[$cur] ?? null;
			}
		}
	}

	private function readNumbering($xml) {
		$map = [];
		if (!$xml) return $map;
		$d = new DOMDocument();
		if (!@$d->loadXML($xml)) return $map;
		// abstractNumId => type
		$abs = [];
		foreach ($d->getElementsByTagNameNS(self::W, 'abstractNum') as $an) {
			$aid = $an->getAttributeNS(self::W, 'abstractNumId');
			$type = 'bullet';
			foreach ($an->getElementsByTagNameNS(self::W, 'numFmt') as $nf) {
				$v = $nf->getAttributeNS(self::W, 'val');
				if ($v && $v !== 'bullet' && $v !== 'none') { $type = 'order'; }
				break; // level pertama saja
			}
			$abs[$aid] = $type;
		}
		foreach ($d->getElementsByTagNameNS(self::W, 'num') as $num) {
			$numId = $num->getAttributeNS(self::W, 'numId');
			$ai = $this->first($num, 'abstractNumId');
			$aid = $ai ? $ai->getAttributeNS(self::W, 'val') : '';
			$map[$numId] = $abs[$aid] ?? 'bullet';
		}
		return $map;
	}

	/* ------------------------------------------------------------------ util DOM */

	private function first($el, $localName) {
		if (!$el) return null;
		foreach ($el->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $localName && $c->namespaceURI === self::W) return $c;
		// longgar: cari di mana saja bila bukan anak langsung (mis. name di styles)
		foreach ($el->getElementsByTagNameNS(self::W, $localName) as $c) return $c;
		return null;
	}

	private function childrenNs($el, $ns) {
		$out = [];
		if (!$el) return $out;
		foreach ($el->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->namespaceURI === $ns) $out[] = $c;
		return $out;
	}
}
