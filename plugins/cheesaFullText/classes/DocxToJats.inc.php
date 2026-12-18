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

	private $zip;
	private $rels = [];        // rId => target (mis. media/image1.png)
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
		$this->out->formatOutput = true;
		$article = $this->out->createElement('article');
		$article->setAttribute('xmlns:xlink', self::XLINK);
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

		foreach ($this->childrenNs($body, self::W) as $node) {
			$ln = $node->localName;
			if ($ln === 'p') {
				$info = $this->paragraph($node);
				if ($info['heading'] > 0) {
					$flushList();
					$refList = null;
					$lvl = $info['heading'];
					while ($stack && end($stack)['level'] >= $lvl) array_pop($stack);
					$titleText = trim($info['text']);
					if ($this->title === '' && $lvl === 1) $this->title = $titleText;
					if (preg_match('/^(references|bibliography|daftar\s*pustaka|referensi)\b/i', $titleText)) {
						$rl = $this->out->createElement('ref-list');
						$t = $this->out->createElement('title'); $t->appendChild($this->out->createTextNode($titleText)); $rl->appendChild($t);
						($stack ? end($stack)['el'] : $jbody)->appendChild($rl);
						$refList = $rl;
						// jangan push ke stack: paragraf berikut jadi <ref>
					} else {
						$sec = $this->out->createElement('sec');
						$t = $this->out->createElement('title');
						$this->appendRuns($t, $info['runs']);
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
				if ($info['list'] !== null) {
					$type = $info['list'];
					if ($list && $listType !== $type) $flushList();
					if (!$list) { $list = $this->out->createElement('list'); $list->setAttribute('list-type', $type); $listType = $type; }
					$li = $this->out->createElement('list-item');
					$p = $this->out->createElement('p'); $this->appendRuns($p, $info['runs']); $li->appendChild($p);
					$list->appendChild($li);
					continue;
				}
				// paragraf biasa
				$flushList();
				if (trim($info['text']) === '') continue;
				if ($refList) {
					$ref = $this->out->createElement('ref');
					$mc = $this->out->createElement('mixed-citation'); $this->appendRuns($mc, $info['runs']); $ref->appendChild($mc);
					$refList->appendChild($ref);
				} else {
					$p = $this->out->createElement('p'); $this->appendRuns($p, $info['runs']);
					$parentNow()->appendChild($p);
				}
			} elseif ($ln === 'tbl') {
				$flushList();
				$refList = null;
				$tw = $this->tableWrap($node);
				if ($tw) $parentNow()->appendChild($tw);
			}
		}
		$flushList();
		$zip->close();

		$this->dropEmptySections($jbody);

		$xml = $this->out->saveXML();
		return ['xml' => $xml, 'images' => $this->images, 'title' => $this->title];
	}

	/** Buang <sec> yang isinya hanya <title> (mis. heading judul di awal). */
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
		}
		$runs = []; $text = ''; $images = [];
		foreach ($this->childrenNs($p, self::W) as $r) {
			if ($r->localName === 'r') {
				$fmt = $this->runFormat($r);
				foreach ($this->childrenNs($r, self::W) as $c) {
					if ($c->localName === 't') { $runs[] = ['t' => $c->textContent, 'f' => $fmt]; $text .= $c->textContent; }
					elseif ($c->localName === 'br' || $c->localName === 'cr') { $runs[] = ['br' => true]; }
					elseif ($c->localName === 'tab') { $runs[] = ['t' => ' ', 'f' => $fmt]; $text .= ' '; }
					elseif ($c->localName === 'drawing' || $c->localName === 'pict' || $c->localName === 'object') {
						$img = $this->extractImage($c); if ($img) $images[] = $img;
					}
				}
			} elseif ($r->localName === 'hyperlink') {
				foreach ($r->getElementsByTagNameNS(self::W, 't') as $t) { $runs[] = ['t' => $t->textContent, 'f' => []]; $text .= $t->textContent; }
			}
		}
		return ['heading' => $heading, 'list' => $listType, 'runs' => $runs, 'text' => $text, 'images' => $images];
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

	/* ------------------------------------------------------------------ gambar */

	private function extractImage($drawing) {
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
				foreach ($this->childrenNs($tc, self::W) as $cp) {
					if ($cp->localName === 'p') {
						$info = $this->paragraph($cp);
						if (trim($info['text']) !== '') { $pp = $this->out->createElement('p'); $this->appendRuns($pp, $info['runs']); $td->appendChild($pp); }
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
			}
		}
		return $map;
	}

	private function readStyles($xml) {
		$this->styleLevel = []; $this->styleList = [];
		if (!$xml) return;
		$d = new DOMDocument();
		if (!@$d->loadXML($xml)) return;
		foreach ($d->getElementsByTagNameNS(self::W, 'style') as $s) {
			$id = $s->getAttributeNS(self::W, 'styleId');
			$nameEl = null;
			foreach ($s->childNodes as $c) if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === 'name') { $nameEl = $c; break; }
			$name = $nameEl ? strtolower($nameEl->getAttributeNS(self::W, 'val')) : strtolower($id);
			// heading level
			if (preg_match('/heading\s*([1-6])/', $name, $m) || preg_match('/heading([1-6])/', strtolower($id), $m)) {
				$lv = (int) $m[1]; if ($lv >= 1 && $lv <= 3) $this->styleLevel[$id] = $lv;
			}
			// style daftar: numId pada definisi style -> tipe; atau dari nama
			$numId = '';
			foreach ($s->getElementsByTagNameNS(self::W, 'numId') as $n) { $numId = $n->getAttributeNS(self::W, 'val'); break; }
			if ($numId !== '' && isset($this->numType[$numId])) $this->styleList[$id] = $this->numType[$numId];
			elseif (strpos($name, 'list number') !== false || strpos($name, 'list continue') !== false) $this->styleList[$id] = 'order';
			elseif (strpos($name, 'list bullet') !== false) $this->styleList[$id] = 'bullet';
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
