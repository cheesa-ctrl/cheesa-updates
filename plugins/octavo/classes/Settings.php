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
        'style' => ['select', 'hub'],
        // the journal hub style
        'menuOn' => ['bool', true], 'infoLabel' => ['text', 'Journal information', true], 'infoLinks' => ['area', "About the journal|about\nEditorial board|about/editorialTeam\nAuthor guidelines|about/submissions#authorGuidelines\nSubmissions|about/submissions\nPrivacy statement|about/privacy\nContact|about/contact", true],
        'browseLabel' => ['text', 'Browse', true], 'browseLinks' => ['area', "Current issue|issue/current\nAll issues|issue/archive\nSearch articles|search", true], 'browseYears' => ['bool', true],
        'chiefOn' => ['bool', true], 'factsOn' => ['bool', true], 'facts' => ['area', '', true], 'introOn' => ['bool', true], 'introMore' => ['text', 'Read more', true],
        'artOn' => ['bool', true], 'artTitle' => ['text', 'Recent articles', true], 'artSource' => ['select', 'latest'], 'artCount' => ['count', 9], 'artView' => ['select', 'grid'], 'artImages' => ['select', 'auto'], 'artText' => ['bool', true], 'artAuthors' => ['bool', true], 'artShare' => ['bool', true], 'issueOn' => ['bool', false],
        'readOn' => ['bool', true], 'readTitle' => ['text', 'Most read articles', true], 'readCount' => ['count', 6],
        'homeSide' => ['select', 'below'], 'partnersTitle' => ['text', 'We work in partnership with', true], 'partners' => ['area', ''],
        'alertsLabel' => ['text', 'Get article alerts', true], 'alertsUrl' => ['text', 'user/register'],
        // all styles
        'primary' => ['color', '#163a26'], 'accent' => ['color', '#e2a913'], 'soft' => ['color', '#8fa68a'], 'background' => ['color', '#f3eedf'], 'ink' => ['color', '#22301f'],
        'headFont' => ['select', 'lora'], 'font' => ['select', 'inter'], 'corners' => ['select', 'card'], 'width' => ['int', 1240], 'ornament' => ['select', 'sprig'], 'headLayout' => ['select', 'masthead'], 'headTag' => ['text', '', true], 'headMark' => ['bool', true], 'headName' => ['bool', false], 'logoHeight' => ['count', 72],
        'topOn' => ['bool', true], 'topText' => ['text', '', true], 'topContact' => ['text', '', true],
        'sticky' => ['bool', true], 'submitLabel' => ['text', 'Submit your paper', true], 'submitUrl' => ['text', ''], 'showIssn' => ['bool', true],
        'heroOn' => ['bool', true], 'heroTitle' => ['text', '', true], 'heroText' => ['area', '', true], 'heroTitleColor' => ['color', '#ffffff'], 'heroBadge' => ['text', '', true],
        'heroBtn' => ['text', 'Read the latest issue', true], 'heroBtnUrl' => ['text', 'issue/current'], 'heroChecks' => ['area', "Peer-reviewed\nOnline submission", true],
        'heroArt' => ['select', 'links'], 'heroImage' => ['url', ''], 'heroCardTitle' => ['text', 'Where would you like to start?', true], 'heroCardText' => ['text', '', true],
        'heroLinks' => ['area', "fa-paper-plane|Submit a manuscript|Online, through this site|about/submissions\nfa-book|Read the current issue|The latest published articles|issue/current\nfa-archive|Browse the archive|All volumes and issues|issue/archive\nfa-users|Meet the editors|The people behind the journal|about/editorialTeam", true],
        'stepsOn' => ['bool', true], 'stepsEyebrow' => ['text', 'How it works', true], 'stepsTitle' => ['text', 'From manuscript to published article', true],
        'heroSteps' => ['area', "Submit|Send your manuscript through this site.\nPeer review|Reviewers read it and advise the editor.\nPublished|The accepted article appears in an issue.", true],
        'whyEyebrow' => ['text', '', true], 'whyTitle' => ['text', '', true], 'whyText' => ['area', '', true], 'whyItems' => ['area', '', true], 'whyStats' => ['area', '', true],
        'searchOn' => ['bool', true], 'searchHint' => ['text', 'Title, topic or method', true],
        'ctaOn' => ['bool', true], 'ctaTitle' => ['text', 'Publish with us', true], 'ctaText' => ['area', 'Read the author guidelines, then submit your manuscript online.', true],
        'logosTitle' => ['text', 'Indexed in', true], 'logos' => ['area', ''],
        'footerBg' => ['color', ''], 'footerHtml' => ['select', 'auto'], 'footerAbout' => ['area', '', true], 'footerContact' => ['area', '', true], 'footerLinks' => ['area', '', true], 'social' => ['area', ''],
        'css' => ['area', ''], 'carry' => ['bool', true],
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
    /** Defaults that differ from the list above, by style. */
    const STYLES = [
        'garden' => [],
        'hub' => ['primary' => '#15568f', 'accent' => '#f4a53a', 'soft' => '#bcd9ee', 'background' => '#f3f7fa', 'ink' => '#1c2833', 'headFont' => 'same', 'corners' => 'soft', 'headLayout' => 'auto', 'stepsOn' => false],
    ];
    const CHOICES = ['style' => ['hub', 'garden'], 'artSource' => ['latest', 'issue'], 'artView' => ['grid', 'list'], 'artImages' => ['auto', 'always', 'never'], 'homeSide' => ['below', 'right'], 'font' => ['jakarta', 'inter', 'poppins', 'source', 'serif', 'lora', 'system'], 'headFont' => ['same', 'poppins', 'cormorant', 'lora', 'serif', 'jakarta'], 'corners' => ['card', 'round', 'soft', 'straight'], 'heroArt' => ['links', 'cover', 'none'], 'ornament' => ['sprig', 'flower', 'leaves', 'none'], 'headLayout' => ['masthead', 'bar', 'auto'], 'footerHtml' => ['auto', 'dark', 'light'], 'boardCount' => ['3', '4', '6', '8', '12', '0'], 'wPopularPeriod' => ['all', '12']];
    const FONTS = [
        'jakarta' => ['Plus Jakarta Sans', 'Plus+Jakarta+Sans:wght@400;500;600;700;800', "'Plus Jakarta Sans'"],
        'inter' => ['Inter', 'Inter:wght@400;500;600;700;800', "'Inter'"],
        'source' => ['Source Sans 3', 'Source+Sans+3:wght@400;500;600;700;800', "'Source Sans 3'"],
        'serif' => ['Source Serif 4 (classic)', 'Source+Serif+4:wght@400;500;600;700;800', "'Source Serif 4', Georgia"],
        'poppins' => ['Poppins', 'Poppins:wght@400;500;600;700', "'Poppins'"],
        'lora' => ['Lora (classic)', 'Lora:wght@400;500;600;700', "'Lora', Georgia"],
        'cormorant' => ['Cormorant Garamond (botanical)', 'Cormorant+Garamond:wght@500;600;700', "'Cormorant Garamond', Georgia"],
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

    /** Default of a setting in the style that is in use. */
    public function def($n)
    {
        $style = $n === 'style' ? '' : $this->get('style');
        return self::STYLES[$style][$n] ?? self::FIELDS[$n][1];
    }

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
        if ($t === 'select' && !in_array((string) $v, self::CHOICES[$n], true)) return $this->def($n); // a choice of an older version
        return $t === 'bool' ? (bool) (int) $v : ($t === 'int' || $t === 'count' ? (int) $v : (string) $v);
    }

    /** Saved value for the dashboard, one language. */
    public function saved($n, $l = null)
    {
        $v = $this->stored($n); $d = $this->def($n);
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
        if ($t === 'color' && !($v === '' && self::FIELDS[$n][1] === '') && !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v)) return [$v, 'Colours must be a code such as #163a26.'];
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
