<?php

/**
 * Every setting of the theme, with its type and default.
 * Names used by the dashboard: o.NAME, and o.NAME@fr_CA for another language.
 */

namespace Meridian;

class Settings
{
    /** type, default, per language? */
    const FIELDS = [
        'style' => ['select', 'portal'],
        // the portal style
        'megaOn' => ['bool', true], 'megaLabel' => ['text', 'Publish', true],
        'megaLinks' => ['area', "Submissions|Author guidelines|about/submissions#authorGuidelines\nSubmissions|Start a submission|about/submissions\nPolicies|About the journal|about\nPolicies|Privacy statement|about/privacy\nReview and publication|Editorial team|about/editorialTeam\nReview and publication|All issues|issue/archive", true],
        'megaTitle' => ['text', 'Submit your manuscript', true], 'megaText' => ['area', 'Read the author guidelines, then send your paper through this site.', true], 'megaBtn' => ['text', 'Learn more', true], 'megaBtnUrl' => ['text', 'about/submissions'],
        'featOn' => ['bool', true], 'featSource' => ['select', 'latest'], 'featId' => ['text', ''], 'featLabel' => ['text', 'Featured article', true], 'featTitle' => ['text', '', true], 'featText' => ['area', '', true], 'featImage' => ['url', ''], 'featUrl' => ['text', ''],
        'artOn' => ['bool', true], 'artTitle' => ['text', 'Latest articles', true], 'artSource' => ['select', 'latest'], 'artCount' => ['count', 9], 'artImages' => ['select', 'auto'], 'artText' => ['bool', true], 'artAuthors' => ['bool', true], 'issueOn' => ['bool', false],
        'topicsOn' => ['bool', true], 'topicsTitle' => ['text', 'Browse by topic', true], 'topicsCount' => ['count', 8], 'topics' => ['area', '', true],
        'promosTitle' => ['text', 'Collections and calls', true], 'promos' => ['area', '', true],
        'socialSide' => ['bool', true], 'socialTitle' => ['text', 'Connect with us', true],
        // all styles
        'primary' => ['color', '#0a2232'], 'sea' => ['color', '#1f8a9e'], 'accent' => ['color', '#f2b127'], 'soft' => ['color', '#8fd6d9'], 'background' => ['color', '#f8f3ec'], 'ink' => ['color', '#122c3c'],
        'headFont' => ['select', 'dmserif'], 'font' => ['select', 'manrope'], 'corners' => ['select', 'card'], 'width' => ['int', 1240], 'ornament' => ['select', 'tide'], 'headLayout' => ['select', 'auto'], 'headTag' => ['text', '', true], 'headMark' => ['bool', true], 'headName' => ['bool', false], 'logoHeight' => ['count', 72],
        'topOn' => ['bool', true], 'topText' => ['text', '', true], 'topContact' => ['text', '', true],
        'sticky' => ['bool', true], 'submitLabel' => ['text', 'Submit your paper', true], 'submitUrl' => ['text', ''], 'showIssn' => ['bool', true],
        'heroOn' => ['bool', true], 'heroTitle' => ['text', '', true], 'heroText' => ['area', '', true], 'heroTitleColor' => ['color', ''], 'heroTwoTone' => ['bool', true], 'heroBadge' => ['text', '', true],
        'heroBtn' => ['text', 'Read the latest issue', true], 'heroBtnUrl' => ['text', 'issue/current'], 'heroChecks' => ['area', "Peer-reviewed\nOnline submission", true],
        'heroArt' => ['select', 'cover'], 'heroImage' => ['url', ''], 'heroCardTitle' => ['text', 'Where would you like to start?', true], 'heroCardText' => ['text', '', true],
        'heroLinks' => ['area', "fa-paper-plane|Submit a manuscript|Online, through this site|about/submissions\nfa-book|Read the current issue|The latest published articles|issue/current\nfa-archive|Browse the archive|All volumes and issues|issue/archive\nfa-users|Meet the editors|The people behind the journal|about/editorialTeam", true],
        'quickOn' => ['bool', true],
        'stepsOn' => ['bool', true], 'stepsEyebrow' => ['text', 'How it works', true], 'stepsTitle' => ['text', 'From manuscript to published article', true],
        'heroSteps' => ['area', "Submit|Send your manuscript through this site.\nPeer review|Reviewers read it and advise the editor.\nPublished|The accepted article appears in an issue.", true],
        'whyEyebrow' => ['text', '', true], 'whyTitle' => ['text', '', true], 'whyText' => ['area', '', true], 'whyItems' => ['area', '', true], 'whyStats' => ['area', '', true],
        'faqEyebrow' => ['text', 'Questions', true], 'faqTitle' => ['text', 'Common questions from authors', true], 'faqItems' => ['area', '', true],
        'closeOn' => ['bool', true], 'closeTitle' => ['text', 'Ready to submit your manuscript?', true], 'closeText' => ['area', 'Read the author guidelines, then send your paper through this site.', true], 'closeBtn' => ['text', 'Contact the editors', true], 'closeBtnUrl' => ['text', 'about/contact'],
        'searchOn' => ['bool', true], 'searchHint' => ['text', 'Title, topic or method', true],
        'ctaOn' => ['bool', false], 'ctaTitle' => ['text', 'Publish with us', true], 'ctaText' => ['area', 'Read the author guidelines, then submit your manuscript online.', true],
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
        'coast' => [],
        'portal' => ['primary' => '#16205c', 'sea' => '#43308f', 'accent' => '#c21d5e', 'soft' => '#d3cdea', 'background' => '#efeff2', 'ink' => '#1c1d26', 'headFont' => 'same', 'font' => 'source', 'corners' => 'straight', 'headMark' => false, 'sticky' => false, 'quickOn' => false, 'stepsOn' => false, 'ctaOn' => true],
    ];
    const CHOICES = ['style' => ['portal', 'coast'], 'featSource' => ['latest', 'popular', 'article', 'own'], 'artSource' => ['latest', 'popular', 'issue'], 'artImages' => ['auto', 'always', 'never'], 'font' => ['manrope', 'jakarta', 'inter', 'poppins', 'source', 'serif', 'lora', 'system'], 'headFont' => ['same', 'dmserif', 'poppins', 'lora', 'serif', 'jakarta'], 'corners' => ['card', 'round', 'soft', 'straight'], 'heroArt' => ['cover', 'photo', 'links', 'none'], 'ornament' => ['tide', 'waves', 'sun', 'none'], 'headLayout' => ['auto', 'masthead', 'bar'], 'footerHtml' => ['auto', 'dark', 'light'], 'boardCount' => ['3', '4', '6', '8', '12', '0'], 'wPopularPeriod' => ['all', '12']];
    const FONTS = [
        'jakarta' => ['Plus Jakarta Sans', 'Plus+Jakarta+Sans:wght@400;500;600;700;800', "'Plus Jakarta Sans'"],
        'inter' => ['Inter', 'Inter:wght@400;500;600;700;800', "'Inter'"],
        'source' => ['Source Sans 3', 'Source+Sans+3:wght@400;500;600;700;800', "'Source Sans 3'"],
        'serif' => ['Source Serif 4 (classic)', 'Source+Serif+4:wght@400;500;600;700;800', "'Source Serif 4', Georgia"],
        'poppins' => ['Poppins', 'Poppins:wght@400;500;600;700', "'Poppins'"],
        'lora' => ['Lora (classic)', 'Lora:wght@400;500;600;700', "'Lora', Georgia"],
        'dmserif' => ['DM Serif Display (elegant)', 'DM+Serif+Display', "'DM Serif Display', Georgia"],
        'manrope' => ['Manrope', 'Manrope:wght@400;500;600;700;800', "'Manrope'"],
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

    /** What an earlier theme of the same family has stored, except its look: [name => value], ready to be saved here. */
    const LOOK = ['style', 'primary', 'accent', 'soft', 'background', 'ink', 'headFont', 'font', 'corners', 'width', 'ornament', 'headLayout', 'headMark', 'heroTitleColor', 'heroArt', 'footerBg', 'ctaOn', 'logoHeight'];
    public function fromOctavo()
    {
        $out = [];
        foreach (Compat::select("SELECT setting_name, setting_value FROM plugin_settings WHERE plugin_name = 'octavothemeplugin' AND context_id = ?", [$this->cid]) as $r) {
            $n = $r['setting_name']; $v = $r['setting_value'];
            if (!isset(self::FIELDS[$n]) || in_array($n, self::LOOK, true) || $v === null) continue;
            if (strpos($v, 'gz:') === 0) $v = (string) @gzuncompress((string) base64_decode(substr($v, 3)));
            if (!self::ml($n)) { $out['o.' . $n] = $this->cast($n, $v); continue; }
            foreach ((array) json_decode($v, true) as $l => $t) if (is_string($t)) $out['o.' . $n . ($l === $this->primary ? '' : '@' . $l)] = $t;
        }
        return $out;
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
