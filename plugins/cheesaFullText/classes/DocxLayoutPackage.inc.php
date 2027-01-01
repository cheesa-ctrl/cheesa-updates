<?php

/**
 * @file plugins/generic/cheesaFullText/classes/DocxLayoutPackage.inc.php
 * Satu berkas DOCX untuk DocxLayout: bagian XML, relasi, dan gambar.
 */

class DocxLayoutPackage {

	const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
	const R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
	const REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
	const MAX_XML = 62914560;   // 60 MB per bagian XML

	/** @var ZipArchive */
	public $zip;
	private $dom = [];
	private $rels = [];

	public function __construct($path, $what) {
		if (!class_exists('ZipArchive')) throw new Exception('The PHP zip extension is not available on this server.');
		$this->zip = new ZipArchive();
		if ($this->zip->open($path) !== true) throw new Exception('The ' . $what . ' is not a valid .docx file.');
		if ($this->zip->locateName('word/document.xml') === false) throw new Exception('The ' . $what . ' is not a Word .docx file.');
		$root = $this->xml('word/document.xml')->documentElement;
		if (!$root || $root->namespaceURI !== self::W) throw new Exception('The ' . $what . ' uses the "Strict Open XML" format. In Word, save it again as a regular "Word Document (.docx)".');
	}

	/** @return DOMDocument|null */
	public function xml($part) {
		if (array_key_exists($part, $this->dom)) return $this->dom[$part];
		$st = $this->zip->statName($part);
		if (!$st) return $this->dom[$part] = null;
		if ($st['size'] > self::MAX_XML) throw new Exception('The document is too large to process.');
		$s = (string) $this->zip->getFromName($part);
		if (stripos(substr($s, 0, 2000), '<!DOCTYPE') !== false) throw new Exception('The document contains an unexpected DOCTYPE.');
		$d = new DOMDocument();
		$prev = libxml_use_internal_errors(true);
		$ok = $d->loadXML($s, LIBXML_NONET | LIBXML_PARSEHUGE);
		libxml_clear_errors(); libxml_use_internal_errors($prev);
		if (!$ok) { if ($part === 'word/document.xml') throw new Exception('The document is damaged and cannot be read.'); $d = null; }
		return $this->dom[$part] = $d;
	}

	public function setXml($part, DOMDocument $d) { $this->dom[$part] = $d; }

	public static function relsPart($part) { return dirname($part) . '/_rels/' . basename($part) . '.rels'; }

	/** @return array rId => ['type','target','ext'] */
	public function rels($part) {
		if (isset($this->rels[$part])) return $this->rels[$part];
		$out = [];
		$d = $this->xml(self::relsPart($part));
		if ($d) foreach ($d->getElementsByTagNameNS(self::REL, 'Relationship') as $r) {
			$out[$r->getAttribute('Id')] = ['type' => basename($r->getAttribute('Type')), 'target' => $r->getAttribute('Target'), 'ext' => $r->getAttribute('TargetMode') === 'External'];
		}
		return $this->rels[$part] = $out;
	}

	public function addRel($part, $type, $target, $ext = false) {
		$rp = self::relsPart($part);
		$d = $this->xml($rp);
		if (!$d) { $d = new DOMDocument('1.0', 'UTF-8'); $d->loadXML('<Relationships xmlns="' . self::REL . '"/>'); $this->dom[$rp] = $d; }
		$this->rels($part);
		$n = 1; while (isset($this->rels[$part]['rIdL' . $n])) $n++;
		$id = 'rIdL' . $n;
		$r = $d->createElementNS(self::REL, 'Relationship');
		$r->setAttribute('Id', $id);
		$r->setAttribute('Type', self::R . '/' . $type);
		$r->setAttribute('Target', $target);
		if ($ext) $r->setAttribute('TargetMode', 'External');
		$d->documentElement->appendChild($r);
		$this->rels[$part][$id] = ['type' => $type, 'target' => $target, 'ext' => $ext];
		return $id;
	}

	public function removeRel($part, $id) {
		$d = $this->xml(self::relsPart($part));
		if ($d) foreach (iterator_to_array($d->getElementsByTagNameNS(self::REL, 'Relationship'), false) as $r) if ($r->getAttribute('Id') === $id) $r->parentNode->removeChild($r);
		unset($this->rels[$part][$id]);
	}

	/** path di dalam zip untuk target relasi dari word/document.xml */
	public static function resolve($target) {
		if (substr($target, 0, 1) === '/') return ltrim($target, '/');
		$p = [];
		foreach (explode('/', 'word/' . $target) as $s) { if ($s === '..') array_pop($p); elseif ($s !== '.' && $s !== '') $p[] = $s; }
		return implode('/', $p);
	}

	public function image($part, $rid) {
		$all = $this->rels($part);
		$r = $all[$rid] ?? null;
		if (!$r || $r['ext']) return null;
		$path = self::resolve($r['target']);
		$st = $this->zip->statName($path);
		if (!$st || $st['size'] > 104857600) return null;
		$b = $this->zip->getFromName($path);
		return $b === false ? null : ['bytes' => $b, 'ext' => strtolower(pathinfo($path, PATHINFO_EXTENSION))];
	}

	/** daftarkan jenis berkas: 'Default' (ekstensi) atau 'Override' (bagian) */
	public function contentType($kind, $key, $type) {
		$d = $this->xml('[Content_Types].xml'); $ns = $d->documentElement->namespaceURI;
		$attr = $kind === 'Default' ? 'Extension' : 'PartName';
		foreach ($d->getElementsByTagNameNS($ns, $kind) as $e) if (strtolower($e->getAttribute($attr)) === strtolower($key)) { if ($kind === 'Override') $e->setAttribute('ContentType', $type); return; }
		$e = $d->createElementNS($ns, $kind); $e->setAttribute($attr, $key); $e->setAttribute('ContentType', $type);
		if ($kind === 'Default') $d->documentElement->insertBefore($e, $d->documentElement->firstChild); else $d->documentElement->appendChild($e);
	}

	public function flush() {
		foreach ($this->dom as $part => $d) if ($d) $this->zip->addFromString($part, $d->saveXML());
	}
}
