<?php

/**
 * The theme itself, shared by OctavoThemePlugin (OJS 3.2, 3.3) and OctavoPlugin (OJS 3.4, 3.5).
 */

namespace Octavo;

require_once(__DIR__ . '/Compat.php');
require_once(__DIR__ . '/Html.php');
require_once(__DIR__ . '/Carry.php');
require_once(__DIR__ . '/Settings.php');
require_once(__DIR__ . '/Articles.php');
require_once(__DIR__ . '/Hub.php');
require_once(__DIR__ . '/View.php');
require_once(__DIR__ . '/Blocks.php');
require_once(__DIR__ . '/Board.php');
require_once(__DIR__ . '/Widgets.php');
require_once(__DIR__ . '/Dashboard.php');

trait Core
{
    private $_ocDraft = [], $_ocSettings = null, $_ocView = null, $_ocWidgets = null;

    /** Same name on every OJS version, so settings survive an OJS upgrade. */
    public function getName() { return 'octavothemeplugin'; }
    public function getDisplayName() { return __('plugins.themes.octavo.name'); }
    public function getDescription() { return __('plugins.themes.octavo.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        $ok = parent::register($category, $path, $mainContextId);
        if ($ok && $this->getEnabled($mainContextId)) {
            Compat::hook('TemplateManager::setupBackendPage', [$this, 'ocMenu']);
            Compat::hook('TemplateManager::display', [$this, 'ocMenu32']);
        }
        return $ok;
    }

    public function init()
    {
        // the Default Theme holds the basic styles and templates. OJS loads it only when it is turned on in the plugin list
        $reg = Compat::cls('PluginRegistry'); $base = null;
        if (!$reg::getPlugin('themes', 'defaultthemeplugin')) {
            try { $base = $reg::loadPlugin('themes', 'default'); } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); }
        }
        $this->setParent('defaultthemeplugin');
        if (empty($this->parent) && is_object($base) && method_exists($base, 'init')) { $this->parent = $base; $base->init(); }
        $request = Compat::request();
        if (!$request->getContext()) return;
        $this->_ocDraft = (new Dashboard($this))->readDraft($request);
        if (!$this->isActive()) return;
        $this->ocWidgets()->register();
        Compat::hook('LoadHandler', [$this, 'ocPage'], true);
        $s = $this->ocSettings();
        $fonts = array_unique(array_filter([(Settings::FONTS[$s->get('font')] ?? [1 => ''])[1], (Settings::FONTS[$s->get('headFont')] ?? [1 => ''])[1]]));
        if ($fonts) $this->addStyle('octavoFont', 'https://fonts.googleapis.com/css2?family=' . implode('&family=', $fonts) . '&display=swap', ['baseUrl' => '']);
        $this->addStyle('octavo', 'styles/octavo.css');
        $this->addStyle('octavoVars', $this->ocView()->vars() . str_ireplace('</style', '', $s->get('css')), ['inline' => true]);
        $this->addScript('octavo', 'js/octavo.js');
        Compat::hook('TemplateManager::display', [$this, 'ocDisplay']);
        Compat::hook('Templates::Common::Sidebar', [$this, 'ocSidebar'], true);
        if ($this->_ocDraft) {
            (new Dashboard($this))->applyDraft($request, $this->_ocDraft);
            // OJS loads the journal again after the plugins, so the draft is applied once more
            Compat::hook('LoadHandler', function () use ($request) { (new Dashboard($this))->applyDraft($request, $this->_ocDraft); return false; });
        }
    }

    public function ocSettings() { return $this->_ocSettings ?: ($this->_ocSettings = new Settings($this, Compat::request()->getContext(), $this->_ocDraft)); }
    public function ocView() { return $this->_ocView ?: ($this->_ocView = new View($this)); }
    public function ocWidgets() { return $this->_ocWidgets ?: ($this->_ocWidgets = new Widgets($this)); }
    public function ocPreviewing() { return (bool) $this->_ocDraft; }
    public function ocVersion() { return preg_match('#<release>([\d.]+)#', (string) @file_get_contents(dirname(__DIR__) . '/version.xml'), $m) ? $m[1] : '1'; }

    public function ocDisplay($hookName, $args)
    {
        $tm = $args[0];
        $view = $this->ocView()->prepare($tm);
        try { $view->people($tm, (string) $args[1]); } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); }
        $this->ocAssets($tm);
        // named, because Smarty keeps only one anonymous filter
        $tm->registerFilter('output', [$view, 'filter']);
        return false;
    }

    /** Extra styles, only where they are used. */
    private function ocAssets($tm)
    {
        $r = Compat::request(); $page = (string) $r->getRequestedPage(); $own = $page === 'scopusCitations';
        if (!$own && !Widgets::used($r->getContext())) return;
        $base = $r->getBaseUrl() . '/' . $this->getPluginPath(); $v = '?v=' . $this->ocVersion();
        $tm->addStyleSheet('octavoWidgets', $base . '/styles/widgets.css' . $v, ['contexts' => 'frontend']);
        if ($own) $tm->addJavaScript('octavoScopus', $base . '/js/scopus-page.js' . $v, ['contexts' => 'frontend']);
    }

    /** Pages /scopusCitations and /peerReviewers. */
    public function ocPage($hookName, $args)
    {
        if (!in_array($args[0], ['scopusCitations', 'peerReviewers'], true)) return false;
        require_once(__DIR__ . '/PageHandler.php');
        PageHandler::$theme = $this; $args[1] = 'index';
        if (Compat::modern()) $args[3] = new PageHandler();
        else define('HANDLER_CLASS', 'Octavo\PageHandler');
        return true;
    }

    /** Draws the sidebar in place of OJS, so that unsaved custom blocks can be previewed. */
    public function ocSidebar($hookName, $args)
    {
        try {
            $html = $this->ocView()->sidebar($args[1], $this->_ocDraft);
        } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); return false; }
        $args[2] .= $html;
        return true;
    }

    public function ocMenu($hookName, $args = [])
    {
        try {
            $request = Compat::request();
            if (!$this->isActive() || !Dashboard::canUse($request)) return false;
            $c = Compat::cls('TemplateManager'); $tm = $c::getManager($request);
            $tm->addStyleSheet('octavoTabs', Dashboard::TABS, ['inline' => true, 'contexts' => 'backend']);
            $menu = $tm->getState('menu');
            if (!is_array($menu)) return false;
            $item = ['name' => __('plugins.themes.octavo.dashboard'), 'url' => Dashboard::url($request, $this), 'isCurrent' => false, 'icon' => 'Website'];
            $new = []; $done = false;
            foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'settings') { $new['octavo'] = $item; $done = true; } }
            if (!$done) $new['octavo'] = $item;
            $tm->setState(['menu' => $new]);
        } catch (\Throwable $e) { error_log('Octavo Theme: ' . $e->getMessage()); }
        return false;
    }

    /** OJS 3.2 writes its menu in the page itself. */
    public function ocMenu32($hookName, $args)
    {
        if (strpos((string) $args[1], 'frontend/') === 0 || method_exists($args[0], 'getState')) return false;
        $args[0]->registerFilter('output', [$this, 'ocMenuHtml']);
        return false;
    }

    public function ocMenuHtml($html)
    {
        if (!is_string($html) || !strpos($html, 'id="navigationPrimary"')) return $html;
        $request = Compat::request();
        if (!$this->isActive() || !Dashboard::canUse($request)) return $html;
        $li = '<li><a href="' . htmlspecialchars(Dashboard::url($request, $this)) . '">' . htmlspecialchars(__('plugins.themes.octavo.dashboard')) . '</a></li>';
        return preg_replace_callback('#<li><a href="[^"]*/management/settings/website">[^<]*</a></li>#', function ($m) use ($li) { return $m[0] . $li; }, str_replace('</head>', '<style>' . Dashboard::TABS . '</style></head>', $html), 1);
    }

    /** The options of the Default Theme do not apply here. Everything is set in the theme dashboard. */
    public function getOptionsConfig()
    {
        $request = Compat::request();
        if (!Dashboard::canUse($request)) return [];
        return ['ocDashboardLink' => new \PKP\components\forms\FieldHTML('ocDashboardLink', [
            'label' => __('plugins.themes.octavo.appearance'),
            'description' => '<p>' . htmlspecialchars(__('plugins.themes.octavo.appearance.text')) . '</p><p><a class="pkpButton" href="' . htmlspecialchars(Dashboard::url($request, $this)) . '">' . htmlspecialchars(__('plugins.themes.octavo.open')) . '</a></p>',
        ])];
    }


    public function getActions($request, $verb)
    {
        $a = parent::getActions($request, $verb);
        if (!$this->getEnabled() || !$request->getContext()) return $a;
        $link = Compat::cls('LinkAction'); $go = Compat::cls('RedirectAction');
        array_unshift($a, new $link('octavoDashboard', new $go(Dashboard::url($request, $this)), __('plugins.themes.octavo.dashboard'), null));
        return $a;
    }

    public function manage($args, $request)
    {
        if (strpos((string) $request->getUserVar('verb'), 'oc') === 0) (new Dashboard($this))->handle($request);
        return parent::manage($args, $request);
    }
}
