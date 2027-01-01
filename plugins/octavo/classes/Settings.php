<?php

/**
 * Every setting of the theme, with its type and default.
 * Names used by the dashboard: o.NAME, and o.NAME@fr_CA for another language.
 */

namespace Octavo;

class Settings
{
    /** type, default, per language? */
    const FIELDS = [
        'primary' => ['color', '#101a5c'], 'accent' => ['color', '#f0a02c'], 'background' => ['color', '#eef1f8'],
        'font' => ['select', 'jakarta'], 'corners' => ['select', 'round'], 'width' => ['int', 1320],
        'sticky' => ['bool', true], 'submitLabel' => ['text', 'Submit your paper', true], 'submitUrl' => ['text', ''], 'showIssn' => ['bool', true],
        'heroOn' => ['bool', true], 'heroTitle' => ['text', '', true], 'heroText' => ['area', '', true], 'heroTitleColor' => ['color', '#ffffff'], 'heroBadge' => ['text', '', true],
        'heroArt' => ['select', 'route'], 'heroSteps' => ['area', "Submit\nPeer review\nPublished", true], 'heroImage' => ['url', ''],
        'searchOn' => ['bool', true], 'searchHint' => ['text', 'Title, topic or method', true],
        'ctaOn' => ['bool', true], 'ctaTitle' => ['text', 'Publish with us', true], 'ctaText' => ['area', 'Read the author guidelines, then submit your manuscript online.', true],
        'logosTitle' => ['text', 'Indexed in', true], 'logos' => ['area', ''],
        'footerBg' => ['color', ''], 'footerAbout' => ['area', '', true], 'footerContact' => ['area', '', true], 'footerLinks' => ['area', '', true], 'social' => ['area', ''],
        'css' => ['area', ''],
        // editors and reviewers
        'board' => ['people', '[]'], 'reviewers' => ['people', '[]'], 'boardTeam' => ['bool', true], 'boardPage' => ['text', ''], 'reviewersPage' => ['text', ''],
        'boardHome' => ['bool', false], 'boardTitle' => ['text', 'Editorial board', true], 'boardCount' => ['select', '4'],
        // sidebar widgets
        'wMenu' => ['area', "fa-bullseye|Focus and scope|about\nfa-paper-plane|Submissions|about/submissions\nfa-shield|Privacy statement|about/privacy\nfa-envelope|Contact|about/contact"],
        'wReviewerUrl' => ['text', ''], 'wDiversity' => ['count', 6], 'wDiversityMore' => ['text', ''], 'wNews' => ['count', 3], 'wKeywords' => ['count', 30],
        'wPopular' => ['count', 5], 'wPopularPeriod' => ['select', 'all'], 'wEditorial' => ['count', 6], 'wVolumes' => ['count', 5], 'wVisitors' => ['count', 10], 'wCache' => ['count', 12],
        'wPosterTitle' => ['text', '', true], 'wPosterImg' => ['url', ''], 'wPosterAlt' => ['text', '', true], 'wPosterUrl' => ['text', ''],
        // citations
        'scopusUrl' => ['text', ''], 'scopusDocsPdf' => ['text', ''], 'scopusCitedPdf' => ['text', ''], 'scopusCiteScore' => ['text', ''], 'scopusCiteYear' => ['text', ''],
        'scopusQuartile' => ['text', ''], 'scopusSjr' => ['text', ''], 'scopusSnip' => ['text', ''], 'scopusH' => ['text', ''],
        'scholarUrl' => ['text', ''], 'scholarSince' => ['text', ''], 'scholarAll' => ['text', ''], 'scholarAllSince' => ['text', ''], 'scholarH' => ['text', ''], 'scholarHSince' => ['text', ''],
        'scholarI10' => ['text', ''], 'scholarI10Since' => ['text', ''], 'scholarYears' => ['text', ''], 'scholarUpdated' => ['text', ''],
    ];
    const CHOICES = ['font' => ['jakarta', 'inter', 'source', 'serif', 'system'], 'corners' => ['round', 'soft', 'straight'], 'heroArt' => ['route', 'cover', 'none'], 'boardCount' => ['3', '4', '6', '8', '12', '0'], 'wPopularPeriod' => ['all', '12']];
    const FONTS = [
        'jakarta' => ['Plus Jakarta Sans', 'Plus+Jakarta+Sans:wght@400;500;600;700;800', "'Plus Jakarta Sans'"],
        'inter' => ['Inter', 'Inter:wght@400;500;600;700;800', "'Inter'"],
        'source' => ['Source Sans 3', 'Source+Sans+3:wght@400;500;600;700;800', "'Source Sans 3'"],
        'serif' => ['Source Serif 4 (classic)', 'Source+Serif+4:wght@400;500;600;700;800', "'Source Serif 4', Georgia"],
        'system' => ['Device font (lightest)', '', "system-ui, -apple-system, 'Segoe UI'"],
    ];
    const MAX = 60000;

    private $plugin, $cid, $primary, $draft;
    private $raw = [];

    public function __construct($plugin, $context, $draft = [])
    {
        $this->plugin = $plugin; $this->cid = $context ? (int) $context->getId() : 0; $this->primary = $context ? $context->getPrimaryLocale() : ''; $this->draft = $draft;
    }

    public static function ml($n) { return !empty(self::FIELDS[$n][2]); }

    private function stored($n)
    {
        if (!array_key_exists($n, $this->raw)) {
            $v = $this->plugin->getSetting($this->cid, $n);
            if (is_string($v) && strpos($v, 'gz:') === 0) $v = (string) @gzuncompress((string) base64_decode(substr($v, 3)));
            $this->raw[$n] = self::ml($n) ? (is_string($v) ? (array) json_decode($v, true) : []) : $v;
        }
        return $this->raw[$n];
    }

    private function cast($n, $v)
    {
        $t = self::FIELDS[$n][0];
        return $t === 'bool' ? (bool) (int) $v : ($t === 'int' || $t === 'count' ? (int) $v : (string) $v);
    }

    /** Saved value for the dashboard, one language. */
    public function saved($n, $l = null)
    {
        $v = $this->stored($n); $d = self::FIELDS[$n][1];
        if (!self::ml($n)) return $v === null ? $d : $this->cast($n, $v);
        $l = $l ?: $this->primary;
        return isset($v[$l]) ? (string) $v[$l] : ($l === $this->primary ? $d : '');
    }

    /** Value for the site: draft first, then the language of the visitor, then the main language. */
    public function get($n)
    {
        if (!self::ml($n)) return array_key_exists('o.' . $n, $this->draft) ? $this->draft['o.' . $n] : $this->saved($n);
        $l = Compat::locale();
        $at = function ($l) use ($n) { $k = 'o.' . $n . ($l === $this->primary ? '' : '@' . $l); return array_key_exists($k, $this->draft) ? $this->draft[$k] : $this->saved($n, $l); };
        $v = $at($l);
        return $v !== '' || $l === $this->primary ? $v : $at($this->primary);
    }

    public function lines($n)
    {
        $out = [];
        foreach (preg_split('/\r?\n/', $this->get($n)) as $l) if (trim($l) !== '') $out[] = array_pad(array_map('trim', explode('|', $l)), 3, '');
        return $out;
    }

    public function values($langs)
    {
        $out = [];
        foreach (self::FIELDS as $n => $f) {
            if (!self::ml($n)) { $out['o.' . $n] = $this->saved($n); continue; }
            foreach ($langs as $l) $out['o.' . $n . ($l === $this->primary ? '' : '@' . $l)] = $this->saved($n, $l);
        }
        return $out;
    }

    /** @return array|null [name, language] */
    public function key($key, $langs)
    {
        if (strpos($key, 'o.') !== 0) return null;
        $p = explode('@', substr($key, 2), 2); $n = $p[0]; $l = $p[1] ?? $this->primary;
        if (!isset(self::FIELDS[$n]) || (isset($p[1]) && !self::ml($n)) || !in_array($l, $langs, true)) return null;
        return [$n, $l];
    }

    /** @return array [clean value, error or null] */
    public static function clean($n, $v)
    {
        $t = self::FIELDS[$n][0];
        if ($t === 'bool') return [(bool) $v, null];
        if ($t === 'int') return [max(900, min(1800, (int) $v)), null];
        if ($t === 'count') return [max(1, min(500, (int) $v)), null];
        if ($t === 'people') return [Board::clean($v), null];
        $v = trim(str_replace("\r\n", "\n", (string) $v));
        if ($t === 'color' && !($v === '' && self::FIELDS[$n][1] === '') && !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v)) return [$v, 'Colours must be a code such as #101a5c.'];
        if ($t === 'select' && !in_array($v, self::CHOICES[$n], true)) return [$v, 'Unknown choice.'];
        if ($t === 'url' && $v !== '' && !preg_match('#^https?://[^\s"<>\']+$#i', $v)) return [$v, 'The image address must start with https://.'];
        if ($n === 'css' && stripos($v, '</style') !== false) return [$v, 'Extra CSS cannot contain </style>.'];
        if (strlen($v) > self::MAX) return [$v, 'The text is too long.'];
        return [$v, null];
    }

    /** OJS 3.2 and 3.3 keep at most 64 KB per setting, so long lists are compressed. */
    private static function pack($v) { return strlen($v) > 30000 ? 'gz:' . base64_encode(gzcompress($v, 9)) : $v; }

    public function save($set, $langs)
    {
        $ml = [];
        foreach ($set as $key => $v) {
            if (!($k = $this->key($key, $langs))) continue;
            if (self::ml($k[0])) { if (!isset($ml[$k[0]])) $ml[$k[0]] = $this->stored($k[0]); $ml[$k[0]][$k[1]] = $v; }
            else $this->plugin->updateSetting($this->cid, $k[0], is_bool($v) ? ($v ? '1' : '0') : self::pack((string) $v), 'string');
        }
        foreach ($ml as $n => $v) $this->plugin->updateSetting($this->cid, $n, json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'string');
    }
}
