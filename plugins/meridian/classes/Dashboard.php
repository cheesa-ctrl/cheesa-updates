<?php

/**
 * Theme dashboard: one page with every appearance setting and a live preview.
 * Opened through the "manage" action of the plugin list, so OJS checks the role first.
 *
 * Names of the values:
 *   o.NAME    settings of this theme (classes/Settings.php)
 *   cb.*      custom blocks (classes/Blocks.php)
 *   ctx.NAME  journal data that OJS keeps itself (see CTX); ctx.NAME@fr_CA = another language, ctx.NAME.alt = alternative text
 */

namespace Meridian;

class DashError extends \Exception {}

class Dashboard
{
    const CTX = [
        'pageHeaderLogoImage' => 'image', 'homepageImage' => 'image', 'journalThumbnail' => 'image', 'favicon' => 'image',
        'pageFooter' => 'html', 'additionalHomeContent' => 'html', 'sidebar' => 'blocks', 'styleSheet' => 'css',
        'name' => 'text', 'acronym' => 'text', 'description' => 'html', 'about' => 'html',
        'onlineIssn' => 'plain', 'printIssn' => 'plain', 'publisherInstitution' => 'plain', 'publisherUrl' => 'plain',
        'readerInformation' => 'html', 'authorInformation' => 'html', 'librarianInformation' => 'html', 'privacyStatement' => 'html',
        'enableAnnouncements' => 'bool', 'announcementsIntroduction' => 'html', 'numAnnouncementsHomepage' => 'int', 'itemsPerPage' => 'int', 'numPageLinks' => 'int',
    ];
    const CTX_LANG = ['image', 'html', 'text'];
    const MAX_IMAGE = 1500000;

    private $theme;

    public function __construct($theme) { $this->theme = $theme; }

    /* ---------- requests ---------- */

    public static function url($request, $theme, $verb = 'mdDashboard')
    {
        return Compat::componentUrl($request, 'grid.settings.plugins.SettingsPluginGridHandler', 'manage', ['category' => 'themes', 'plugin' => $theme->getName(), 'verb' => $verb]);
    }

    /** Journal Managers, and site administrators who also manage this journal. */
    public static function canUse($request)
    {
        $u = $request->getUser(); $c = $request->getContext();
        return $u && $c && $u->hasRole([16], (int) $c->getId());
    }

    public function handle($request)
    {
        $verb = (string) $request->getUserVar('verb');
        if ($verb === 'mdDashboard') $this->page($request);
        if (!self::canUse($request)) $this->json(['ok' => false, 'code' => 'auth', 'error' => 'This account has no access to the theme dashboard.']);
        if ($verb === 'mdState') $this->json(['ok' => true] + $this->live($request));
        $verb = substr($verb, 2);
        if (!in_array($verb, ['Save', 'Draft', 'Upload', 'BlockCreate', 'BlockDelete', 'PageGet', 'ScopusSave', 'ScopusClear'], true)) $this->json(['ok' => false, 'error' => 'Unknown command.']);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $this->json(['ok' => false, 'error' => 'POST is required.']);
        // The OJS token expires. A new one is sent back so the dashboard can repeat the request by itself.
        if (!$request->checkCSRF()) $this->json(['ok' => false, 'code' => 'csrf', 'token' => Compat::csrf($request)]);
        // Sent as base64 so that security filters on the server do not refuse HTML.
        $in = json_decode((string) base64_decode(strtr((string) $request->getUserVar('data'), '-_', '+/'), true), true);
        if (!is_array($in)) $this->json(['ok' => false, 'error' => 'The data arrived incomplete. It may exceed the size limit of the server.']);
        try {
            $out = $this->{'do' . $verb}($request, $in);
        } catch (DashError $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('Meridian Theme dashboard (' . $verb . '): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->json(['ok' => false, 'error' => 'Something went wrong on the server. The details are in the error log.']);
        }
        $this->json(['ok' => true] + $out);
    }

    private function json($data)
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function page($request)
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Frame-Options: SAMEORIGIN');
        $h = ['Meridian\View', 'e']; $c = $request->getContext();
        $back = $c ? Compat::pageUrl($request, 'management', 'settings', ['website']) : $request->getBaseUrl();
        $stop = '';
        if (!self::canUse($request)) $stop = 'This dashboard is only for the Journal Managers of this journal.';
        elseif (!$this->theme->isActive()) $stop = 'This journal does not use Meridian Theme yet. Choose it under Website > Appearance > Theme, save, then open the dashboard again.';
        $base = $request->getBaseUrl() . '/' . $this->theme->getPluginPath(); $v = $h($this->theme->mdVersion());
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Theme dashboard' . ($c ? ' | ' . $h($c->getLocalizedName()) : '') . '</title>'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">'
            . '<link rel="stylesheet" href="' . $h($base) . '/styles/dashboard.css?v=' . $v . '"></head><body>';
        if ($stop) {
            echo '<main class="cd-stop"><h1>Theme dashboard</h1><p>' . $h($stop) . '</p><a href="' . $h($back) . '">Back to OJS</a></main></body></html>';
            exit;
        }
        $json = json_encode($this->state($request, $back), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        echo '<div id="cd-app"><noscript>This dashboard needs JavaScript.</noscript></div><script type="application/json" id="cd-state">' . $json . '</script>'
            . '<script src="' . $h($base) . '/js/dashboard.js?v=' . $v . '"></script></body></html>';
        exit;
    }

    /* ---------- state ---------- */

    private function live($request) { return ['token' => Compat::csrf($request), 'user' => (int) $request->getUser()->getId()]; }

    private function state($request, $back)
    {
        $c = $request->getContext();
        $u = function ($page = null, $op = null, $path = null) use ($request) { return Compat::pageUrl($request, $page, $op, $path); };
        $preview = [['Home page', $u('index'), 'home'], ['Latest issue', $u('issue', 'current'), 'issue'], ['Archive', $u('issue', 'archive'), 'archive']];
        $a = Compat::select('SELECT s.submission_id AS id FROM submissions s JOIN publications p ON p.publication_id = s.current_publication_id WHERE s.context_id = ? AND s.status = 3 ORDER BY p.date_published DESC, s.submission_id DESC LIMIT 1', [(int) $c->getId()]);
        if ($a) $preview[] = ['Article page', $u('article', 'view', [(int) $a[0]['id']]), 'article'];
        $preview[] = ['About the journal', $u('about'), 'about'];
        $preview[] = ['Submissions', $u('about', 'submissions'), 'submissions'];
        $preview[] = ['Search', $u('search'), 'search'];
        if ($c->getData('enableAnnouncements')) $preview[] = ['Announcements', $u('announcement'), 'news'];
        foreach ([['For readers', 'information', 'readers'], ['For authors', 'information', 'authors'], ['For librarians', 'information', 'librarians'], ['Privacy statement', 'about', 'privacy']] as $x) $preview[] = [$x[0], $u($x[1], $x[2]), $x[2]];
        $preview[] = ['Editorial page', $this->theme->mdView()->boardUrl(), 'team'];
        $preview[] = ['Reviewers', $u('peerReviewers'), 'reviewers'];
        $preview[] = ['Scopus citations', $u('scopusCitations'), 'scopus'];
        $pages = $this->pages($c); $w = $this->theme->mdWidgets(); $js = $request->getBaseUrl() . '/' . $this->theme->getPluginPath() . '/js/';
        foreach ($pages as $p) $preview[] = [$p['title'], View::link($p['path']), 'page:' . strtolower($p['path'])];
        $defaults = [];
        foreach (Settings::FIELDS as $n => $f) $defaults['o.' . $n] = $f[1];
        // what changes with the style: [style => [setting => default]]
        $looks = [];
        foreach (Settings::STYLES as $k => $x) foreach (Settings::STYLES['portal'] as $n => $v) $looks[$k]['o.' . $n] = $x[$n] ?? Settings::FIELDS[$n][1];
        $defaults = array_merge($defaults, $looks[Settings::FIELDS['style'][1]]);
        $name = (string) $c->getLocalizedName(); $mark = (string) $c->getLocalizedData('acronym');
        return $this->live($request) + [
            'urls' => ['api' => self::url($request, $this->theme, 'VERB'), 'back' => $back, 'site' => $u('index'), 'login' => $u('login'), 'plugins' => $u('management', 'settings', ['website']) . '#plugins',
                'nav' => $u('management', 'settings', ['website']) . '#setup/navigationMenus', 'news' => $u('management', 'settings', ['announcements']), 'files' => $request->getBaseUrl() . '/' . Compat::filesPath($c->getId()) . '/'],
            'langs' => $this->langs($c), 'lang' => $c->getPrimaryLocale(), 'blocks' => (object) $this->blocks(), 'custom' => Blocks::names((int) $c->getId()),
            'journal' => ['name' => $name, 'mark' => mb_substr($mark !== '' ? $mark : $name, 0, 2), 'path' => $c->getPath(), 'id' => (int) $c->getId()],
            'values' => $this->values($c), 'defaults' => $defaults, 'looks' => $looks, 'fonts' => array_map(function ($f) { return $f[0]; }, array_intersect_key(Settings::FONTS, array_flip(Settings::CHOICES['font']))), 'headFonts' => array_map(function ($f) { return $f[0]; }, array_intersect_key(Settings::FONTS, array_flip(Settings::CHOICES['headFont']))),
            'pages' => $pages, 'countries' => (object) Compat::countries(), 'scopus' => $w->scopusStatus((int) $c->getId()), 'scopusJs' => [$js . 'vendor/pdf.min.js', $js . 'scopus-parse.js', $js . 'vendor/pdf.worker.min.js'],
            'previews' => $preview, 'octavo' => (object) (new Settings($this->theme, $c))->fromOctavo(), 'version' => $this->theme->mdVersion(),
        ];
    }

    private function values($c)
    {
        $l = array_keys($this->langs($c));
        return (new Settings($this->theme, $c))->values($l) + Blocks::values($c, $l) + $this->ctxValues($c);
    }

    /** Pages made under Setup > Navigation or with the Static Pages plugin. */
    private function pages($c)
    {
        $out = []; $p = $c->getPrimaryLocale();
        foreach ([['n', "SELECT i.navigation_menu_item_id AS id, i.path, x.locale, x.setting_value AS t FROM navigation_menu_items i LEFT JOIN navigation_menu_item_settings x ON x.navigation_menu_item_id = i.navigation_menu_item_id AND x.setting_name = 'title' WHERE i.context_id = ? AND i.type = 'NMI_TYPE_CUSTOM' AND i.path <> ''", true],
            ['s', "SELECT i.static_page_id AS id, i.path, x.locale, x.setting_value AS t FROM static_pages i LEFT JOIN static_page_settings x ON x.static_page_id = i.static_page_id AND x.setting_name = 'title' WHERE i.context_id = ? AND i.path <> ''", $this->hasStatic()]] as $q) {
            if (!$q[2]) continue;
            foreach (Compat::select($q[1], [(int) $c->getId()]) as $r) {
                $k = $q[0] . $r['id']; $t = trim(strip_tags((string) $r['t']));
                if (!isset($out[$k]) || ($r['locale'] === $p && $t !== '')) $out[$k] = ['id' => $k, 'path' => $r['path'], 'title' => $t !== '' ? $t : $r['path']];
            }
        }
        usort($out, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
        return $out;
    }

    private function hasStatic() { $r = Compat::cls('PluginRegistry'); $r::loadCategory('generic', true); return (bool) $r::getPlugin('generic', 'staticpagesplugin'); }

    private function doPageGet($request, $in)
    {
        $c = $request->getContext(); $id = (string) ($in['id'] ?? ''); $text = []; $path = '';
        if ($id === 'team') $text = (array) $c->getData('editorialTeam');
        else {
            foreach ($this->pages($c) as $p) if ($p['id'] === $id) $path = $p['path'];
            if ($path === '') throw new DashError('This page no longer exists. Reload the dashboard.');
            $sql = $id[0] === 'n' ? "SELECT locale, setting_value AS v FROM navigation_menu_item_settings WHERE navigation_menu_item_id = ? AND setting_name = 'content'" : "SELECT locale, setting_value AS v FROM static_page_settings WHERE static_page_id = ? AND setting_name = 'content'";
            foreach (Compat::select($sql, [(int) substr($id, 1)]) as $r) $text[$r['locale']] = (string) $r['v'];
        }
        return ['page' => ['path' => $path, 'content' => (object) array_filter($text, 'is_string')]];
    }

    /** What the browser read from the PDF files. The files themselves are not sent. */
    private function doScopusSave($request, $in)
    {
        $cid = (int) $request->getContext()->getId(); $w = $this->theme->mdWidgets();
        if (!$w->saveScopus($cid, $in)) throw new DashError('The Scopus data is incomplete or too long to store. Nothing was changed.');
        return ['scopus' => $w->scopusStatus($cid)];
    }

    private function doScopusClear($request, $in)
    {
        $cid = (int) $request->getContext()->getId(); $w = $this->theme->mdWidgets(); $w->clearScopus($cid);
        return ['scopus' => $w->scopusStatus($cid)];
    }

    private function langs($c)
    {
        $codes = array_values(array_unique(array_merge([$c->getPrimaryLocale()], (array) $c->getData('supportedFormLocales'))));
        return Compat::localeNames($codes);
    }

    private function ctxValues($c)
    {
        $out = []; $p = $c->getPrimaryLocale();
        foreach (self::CTX as $n => $type) {
            $v = $c->getData($n); $k = 'ctx.' . $n;
            if ($type === 'blocks') $out[$k] = implode(',', array_filter((array) $v, 'is_string'));
            elseif ($type === 'css') $out[$k] = is_array($v) ? (string) ($v['uploadName'] ?? '') : '';
            elseif ($type === 'plain') $out[$k] = (string) $v;
            elseif ($type === 'int') $out[$k] = (int) $v;
            elseif ($type === 'bool') $out[$k] = (bool) $v;
            else foreach ($this->langs($c) as $l => $x) {
                $at = $l === $p ? '' : '@' . $l; $v = $c->getData($n, $l);
                if ($type !== 'image') { $out[$k . $at] = (string) $v; continue; }
                $out[$k . $at] = is_array($v) ? (string) ($v['uploadName'] ?? '') : '';
                $out[$k . '.alt' . $at] = is_array($v) ? (string) ($v['altText'] ?? '') : '';
            }
        }
        return $out;
    }

    private function ctxKey($c, $key)
    {
        if (!preg_match('/^ctx\.(\w+?)(\.alt)?(?:@(.+))?$/', $key, $m) || !isset(self::CTX[$m[1]])) return null;
        $l = $m[3] ?? ''; if ($l === '') $l = $c->getPrimaryLocale();
        $type = self::CTX[$m[1]];
        if (!isset($this->langs($c)[$l]) || (!in_array($type, self::CTX_LANG, true) && isset($m[3])) || (!empty($m[2]) && $type !== 'image')) return null;
        return [$m[1], !empty($m[2]), $l];
    }

    private function blocks()
    {
        $out = []; $reg = Compat::cls('PluginRegistry');
        try { foreach ((array) $reg::loadCategory('blocks', true) as $name => $p) $out[$name] = trim(strip_tags((string) $p->getDisplayName())) ?: $name; } catch (\Throwable $e) {}
        return $out;
    }

    /** Dashboard values in the form OJS stores them. */
    public function ctxParams($c, $set)
    {
        $out = []; $now = Compat::now(); $dir = Compat::baseDir() . '/' . Compat::filesPath($c->getId()) . '/';
        foreach ($set as $key => $v) {
            if (strpos($key, 'ctx.') !== 0 || !($k = $this->ctxKey($c, $key))) continue;
            list($n, $alt, $l) = $k; $type = self::CTX[$n];
            if ($type === 'blocks') { $out[$n] = $v === '' ? [] : explode(',', $v); continue; }
            if ($type === 'css') { $out[$n] = $v === '' ? null : ['name' => $v, 'uploadName' => $v, 'dateUploaded' => $now]; continue; }
            if (!in_array($type, self::CTX_LANG, true)) { $out[$n] = $v === '' ? null : $v; continue; }
            if (!isset($out[$n])) $out[$n] = (array) $c->getData($n);
            if ($type !== 'image') { $out[$n][$l] = $type === 'text' && $v === '' ? null : $v; continue; }
            $old = $out[$n][$l] ?? null;
            if ($alt) { if (is_array($old)) $out[$n][$l]['altText'] = $v; continue; }
            if ($v === '') { $out[$n][$l] = null; continue; }
            $i = @getimagesize($dir . $v);
            $out[$n][$l] = ['name' => $v, 'uploadName' => $v, 'width' => $i ? $i[0] : 0, 'height' => $i ? $i[1] : 0, 'dateUploaded' => $now,
                'altText' => (string) ($set[str_replace('ctx.' . $n, 'ctx.' . $n . '.alt', $key)] ?? (is_array($old) ? ($old['altText'] ?? '') : ''))];
        }
        return $out;
    }

    public function blockSet($c, $set) { return Blocks::merge($c, array_keys($this->langs($c)), $set); }

    /* ---------- save and preview ---------- */

    private function doSave($request, $in)
    {
        $c = $request->getContext(); $cid = (int) $c->getId(); $langs = array_keys($this->langs($c));
        $set = $this->clean($c, (array) ($in['set'] ?? []));   // everything is checked first; one mistake and nothing is saved
        (new Settings($this->theme, $c))->save($set, $langs);
        Blocks::save($cid, $this->blockSet($c, $set));
        $this->theme->mdWidgets()->clearCache($cid);
        if ($params = $this->ctxParams($c, $set)) {
            $new = Compat::contextService()->edit($c, $params, $request);
            $this->cleanUploads($new ?: $c);
        }
        @unlink($this->draftFile($request));
        return ['saved' => count($set)];
    }

    /** Uploads that were never saved are removed after a day, so the folder of the journal stays small. */
    private function cleanUploads($c)
    {
        $used = array_flip(array_filter(array_map('strval', $this->ctxValues($c)), 'strlen'));
        foreach ((array) glob(Compat::baseDir() . '/' . Compat::filesPath($c->getId()) . '/meridian-ctx-*') as $f) if (!isset($used[basename($f)]) && filemtime($f) < time() - 86400) @unlink($f);
    }

    private function doDraft($request, $in)
    {
        $set = $this->clean($request->getContext(), (array) ($in['set'] ?? []), true);
        if (@file_put_contents($this->draftFile($request), "<?php exit; ?>\n" . json_encode($set), LOCK_EX) === false) throw new DashError('The OJS cache folder is not writable, so the preview shows only what is saved.');
        return [];
    }

    private function draftFile($request) { return Compat::baseDir() . '/cache/meridianDraft-' . (int) $request->getContext()->getId() . '-' . (int) $request->getUser()->getId() . '.php'; }

    /** Draft of this user, only for addresses with ?mdpreview=1. */
    public function readDraft($request)
    {
        if (empty($_GET['mdpreview']) || !self::canUse($request)) return [];
        $f = $this->draftFile($request);
        if (!is_file($f) || filemtime($f) < time() - 86400) return [];
        $d = json_decode(substr((string) @file_get_contents($f), 15), true);
        return is_array($d) ? $d : [];
    }

    /** Journal data of the draft, in memory for this request only. */
    public function applyDraft($request, $draft)
    {
        $c = $request->getContext(); if (!$c) return;
        foreach ($this->ctxParams($c, $draft) as $k => $v) $c->setData($k, is_array($v) ? array_filter($v, function ($x) { return $x !== null; }) : $v);
    }

    private function clean($c, $set, $draft = false)
    {
        $langs = array_keys($this->langs($c)); $mine = new Settings($this->theme, $c); $out = [];
        foreach ($set as $n => $v) {
            $err = null; $n = (string) $n;
            if (is_array($v)) continue;
            if ($k = $mine->key($n, $langs)) list($v, $err) = Settings::clean($k[0], $v);
            elseif (strpos($n, 'cb.') === 0 && ($k = Blocks::key($c, $langs, $n))) $v = $k[0] === 'show' ? (bool) $v : ($k[0] === 'title' ? trim((string) $v) : (string) $v);
            elseif ($k = $this->ctxKey($c, $n)) {
                $type = $k[1] ? 'alt' : self::CTX[$k[0]];
                if ($type === 'int') $v = max(0, (int) $v);
                elseif ($type === 'bool') $v = (bool) $v;
                elseif ($type === 'text' || $type === 'plain') $v = trim((string) $v);
                elseif ($type === 'alt') $v = trim(strip_tags((string) $v));
                elseif ($type === 'blocks') {
                    $have = $this->blocks(); $was = (array) $c->getData('sidebar');
                    $v = implode(',', array_unique(array_filter(array_map('trim', explode(',', (string) $v)), function ($b) use ($have, $was) { return isset($have[$b]) || ($b !== '' && in_array($b, $was, true)); })));
                } elseif ($type === 'image' || $type === 'css') {
                    $v = (string) $v;
                    if ($v !== '' && $v !== $this->ctxValues($c)[$n] && (!preg_match($type === 'css' ? '/^[\w.-]+\.css$/i' : '/^[\w.-]+\.(jpe?g|png|gif|webp|ico)$/i', $v) || !is_file(Compat::baseDir() . '/' . Compat::filesPath($c->getId()) . '/' . $v))) $err = 'The uploaded file "' . $v . '" is no longer on the server. Upload it again.';
                } else $v = (string) $v;
                if (is_string($v) && strlen($v) > 400000) $err = 'The text is too long.';
            } else continue;
            if ($err) { if ($draft) continue; throw new DashError($err); }
            $out[$n] = $v;
        }
        if (!$draft) {
            if ($err = Blocks::problem($c, $this->blockSet($c, $out), Settings::MAX)) throw new DashError($err);
            $this->checkCtx($c, $out, $langs);
        }
        return $out;
    }

    /** The own rules of OJS: ISSN, addresses, required fields. */
    private function checkCtx($c, $set, $langs)
    {
        $props = [];
        foreach ($this->ctxParams($c, $set) as $n => $v) {
            if (in_array(self::CTX[$n], ['image', 'css', 'blocks'], true)) continue;
            $props[$n] = is_array($v) ? array_map('strval', array_intersect_key($v, array_flip($langs))) : $v;
        }
        if (!$props) return;
        $labels = ['name' => 'Journal title', 'acronym' => 'Initials', 'onlineIssn' => 'Online ISSN', 'printIssn' => 'Print ISSN', 'publisherUrl' => 'Publisher link', 'itemsPerPage' => 'Items per page', 'numPageLinks' => 'Page links'];
        foreach ((array) Compat::contextService()->validate('edit', $props, $langs, $c->getPrimaryLocale()) as $n => $e) {
            while (is_array($e)) $e = reset($e);
            throw new DashError(($labels[$n] ?? $n) . ': ' . $e);
        }
    }

    private function doUpload($request, $in)
    {
        $c = $request->getContext(); $for = (string) ($in['for'] ?? '');
        $bin = base64_decode(preg_replace('#^data:[^,]*,#', '', (string) ($in['file'] ?? $in['image'] ?? '')), true);
        if (!$bin) throw new DashError('The file cannot be read.');
        if (strlen($bin) > self::MAX_IMAGE) throw new DashError('The file is too large.');
        $type = self::CTX[$for] ?? '';
        if ($type === 'css') {
            if (strpos($bin, "\0") !== false || stripos($bin, '<?php') !== false || stripos($bin, '<script') !== false) throw new DashError('This is not a CSS file.');
            $ext = 'css';
        } else {
            $i = @getimagesizefromstring($bin);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico'][$i['mime'] ?? ''] ?? null;
            if (!$ext || ($ext === 'ico' && $for !== 'favicon')) throw new DashError('The image must be JPG, PNG, GIF or WebP.');
        }
        $name = 'meridian-' . ($type ? 'ctx-' . $for : 'img') . '-' . substr(sha1($bin), 0, 14) . '.' . $ext;
        $pfm = Compat::cls('PublicFileManager'); $pfm = new $pfm();
        if (!$pfm->writeContextFile((int) $c->getId(), $name, $bin)) throw new DashError('The file could not be saved in the public folder of the journal.');
        return ['name' => $name, 'url' => $request->getBaseUrl() . '/' . Compat::filesPath($c->getId()) . '/' . $name];
    }

    /* ---------- custom blocks ---------- */

    private function needBlocks($request)
    {
        $n = Blocks::names((int) $request->getContext()->getId());
        if ($n === null) throw new DashError('Custom blocks need the Custom Block Manager plugin. Turn it on under Website > Plugins, then reload this page.');
        return $n;
    }

    private function doBlockCreate($request, $in)
    {
        $this->needBlocks($request); $c = $request->getContext(); $t = trim(strip_tags((string) ($in['title'] ?? '')));
        if ($t === '') throw new DashError('The block needs a title.');
        $n = Blocks::create($c, mb_substr($t, 0, 200), $this->blocks());
        return ['name' => $n, 'values' => Blocks::values($c, array_keys($this->langs($c)), $n)];
    }

    private function doBlockDelete($request, $in)
    {
        $n = (string) ($in['name'] ?? ''); $c = $request->getContext();
        if (!in_array($n, $this->needBlocks($request), true)) throw new DashError('This block no longer exists. Reload the page.');
        $side = (array) $c->getData('sidebar');
        if (in_array($n, $side, true)) Compat::contextService()->edit($c, ['sidebar' => array_values(array_diff($side, [$n]))], $request);
        Blocks::delete((int) $c->getId(), $n);
        return [];
    }
}
