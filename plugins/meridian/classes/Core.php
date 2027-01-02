<?php

/**
 * The theme itself, shared by MeridianThemePlugin (OJS 3.2, 3.3) and MeridianPlugin (OJS 3.4, 3.5).
 */

namespace Meridian;

require_once(__DIR__ . '/Compat.php');
require_once(__DIR__ . '/Html.php');
require_once(__DIR__ . '/Carry.php');
require_once(__DIR__ . '/Settings.php');
require_once(__DIR__ . '/Articles.php');
require_once(__DIR__ . '/Portal.php');
require_once(__DIR__ . '/View.php');
require_once(__DIR__ . '/Blocks.php');
require_once(__DIR__ . '/Board.php');
require_once(__DIR__ . '/Widgets.php');
require_once(__DIR__ . '/Dashboard.php');

trait Core
{
    private $_mdDraft = [], $_mdSettings = null, $_mdView = null, $_mdWidgets = null;

    /** Same name on every OJS version, so settings survive an OJS upgrade. */
    public function getName() { return 'meridianthemeplugin'; }
    public function getDisplayName() { return __('plugins.themes.meridian.name'); }
    public function getDescription() { return __('plugins.themes.meridian.description'); }

    public function register($category, $path, $mainContextId = null)
    {
        $ok = parent::register($category, $path, $mainContextId);
        if ($ok && $this->getEnabled($mainContextId)) {
            Compat::hook('TemplateManager::setupBackendPage', [$this, 'mdMenu']);
            Compat::hook('TemplateManager::display', [$this, 'mdMenu32']);
        }
        return $ok;
    }

    public function init()
    {
        // the Default Theme holds the basic styles and templates. OJS loads it only when it is turned on in the plugin list
        $reg = Compat::cls('PluginRegistry'); $base = null;
        if (!$reg::getPlugin('themes', 'defaultthemeplugin')) {
            try { $base = $reg::loadPlugin('themes', 'default'); } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); }
        }
        $this->setParent('defaultthemeplugin');
        if (empty($this->parent) && is_object($base) && method_exists($base, 'init')) { $this->parent = $base; $base->init(); }
        $request = Compat::request();
        if (!$request->getContext()) return;
        $this->_mdDraft = (new Dashboard($this))->readDraft($request);
        if (!$this->isActive()) return;
        $this->mdWidgets()->register();
        Compat::hook('LoadHandler', [$this, 'mdPage'], true);
        $s = $this->mdSettings();
        $fonts = array_unique(array_filter([(Settings::FONTS[$s->get('font')] ?? [1 => ''])[1], (Settings::FONTS[$s->get('headFont')] ?? [1 => ''])[1]]));
        if ($fonts) $this->addStyle('meridianFont', 'https://fonts.googleapis.com/css2?family=' . implode('&family=', $fonts) . '&display=swap', ['baseUrl' => '']);
        $this->addStyle('meridian', 'styles/meridian.css');
        $this->addStyle('meridianVars', $this->mdView()->vars() . str_ireplace('</style', '', $s->get('css')), ['inline' => true]);
        $this->addScript('meridian', 'js/meridian.js');
        Compat::hook('TemplateManager::display', [$this, 'mdDisplay']);
        Compat::hook('Templates::Common::Sidebar', [$this, 'mdSidebar'], true);
        if ($this->_mdDraft) {
            (new Dashboard($this))->applyDraft($request, $this->_mdDraft);
            // OJS loads the journal again after the plugins, so the draft is applied once more
            Compat::hook('LoadHandler', function () use ($request) { (new Dashboard($this))->applyDraft($request, $this->_mdDraft); return false; });
        }
    }

    public function mdSettings() { return $this->_mdSettings ?: ($this->_mdSettings = new Settings($this, Compat::request()->getContext(), $this->_mdDraft)); }
    public function mdView() { return $this->_mdView ?: ($this->_mdView = new View($this)); }
    public function mdWidgets() { return $this->_mdWidgets ?: ($this->_mdWidgets = new Widgets($this)); }
    public function mdPreviewing() { return (bool) $this->_mdDraft; }
    public function mdVersion() { return preg_match('#<release>([\d.]+)#', (string) @file_get_contents(dirname(__DIR__) . '/version.xml'), $m) ? $m[1] : '1'; }

    public function mdDisplay($hookName, $args)
    {
        $tm = $args[0];
        $view = $this->mdView()->prepare($tm);
        try { $view->people($tm, (string) $args[1]); } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); }
        $this->mdAssets($tm);
        // named, because Smarty keeps only one anonymous filter
        $tm->registerFilter('output', [$view, 'filter']);
        return false;
    }

    /** Extra styles, only where they are used. */
    private function mdAssets($tm)
    {
        $r = Compat::request(); $page = (string) $r->getRequestedPage(); $own = $page === 'scopusCitations';
        if (!$own && !Widgets::used($r->getContext())) return;
        $base = $r->getBaseUrl() . '/' . $this->getPluginPath(); $v = '?v=' . $this->mdVersion();
        $tm->addStyleSheet('meridianWidgets', $base . '/styles/widgets.css' . $v, ['contexts' => 'frontend']);
        if ($own) $tm->addJavaScript('meridianScopus', $base . '/js/scopus-page.js' . $v, ['contexts' => 'frontend']);
    }

    /** Pages /scopusCitations and /peerReviewers. */
    public function mdPage($hookName, $args)
    {
        if (!in_array($args[0], ['scopusCitations', 'peerReviewers'], true)) return false;
        require_once(__DIR__ . '/PageHandler.php');
        PageHandler::$theme = $this; $args[1] = 'index';
        if (Compat::modern()) $args[3] = new PageHandler();
        else define('HANDLER_CLASS', 'Meridian\PageHandler');
        return true;
    }

    /** Draws the sidebar in place of OJS, so that unsaved custom blocks can be previewed. */
    public function mdSidebar($hookName, $args)
    {
        try {
            $html = $this->mdView()->sidebar($args[1], $this->_mdDraft);
        } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); return false; }
        $args[2] .= $html;
        return true;
    }

    public function mdMenu($hookName, $args = [])
    {
        try {
            $request = Compat::request();
            if (!$this->isActive() || !Dashboard::canUse($request)) return false;
            $c = Compat::cls('TemplateManager'); $tm = $c::getManager($request);
            $tm->addStyleSheet('meridianTabs', Dashboard::TABS, ['inline' => true, 'contexts' => 'backend']);
            $menu = $tm->getState('menu');
            if (!is_array($menu)) return false;
            $item = ['name' => __('plugins.themes.meridian.dashboard'), 'url' => Dashboard::url($request, $this), 'isCurrent' => false, 'icon' => 'Website'];
            $new = []; $done = false;
            foreach ($menu as $k => $v) { $new[$k] = $v; if ($k === 'settings') { $new['meridian'] = $item; $done = true; } }
            if (!$done) $new['meridian'] = $item;
            $tm->setState(['menu' => $new]);
        } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); }
        return false;
    }

    /** OJS 3.2 writes its menu in the page itself. */
    public function mdMenu32($hookName, $args)
    {
        if (strpos((string) $args[1], 'frontend/') === 0 || method_exists($args[0], 'getState')) return false;
        $args[0]->registerFilter('output', [$this, 'mdMenuHtml']);
        return false;
    }

    public function mdMenuHtml($html)
    {
        if (!is_string($html) || !strpos($html, 'id="navigationPrimary"')) return $html;
        $request = Compat::request();
        if (!$this->isActive() || !Dashboard::canUse($request)) return $html;
        $li = '<li><a href="' . htmlspecialchars(Dashboard::url($request, $this)) . '">' . htmlspecialchars(__('plugins.themes.meridian.dashboard')) . '</a></li>';
        return preg_replace_callback('#<li><a href="[^"]*/management/settings/website">[^<]*</a></li>#', function ($m) use ($li) { return $m[0] . $li; }, str_replace('</head>', '<style>' . Dashboard::TABS . '</style></head>', $html), 1);
    }

    /** The options of the Default Theme do not apply here. Everything is set in the theme dashboard. */
    public function getOptionsConfig()
    {
        $request = Compat::request();
        if (!Dashboard::canUse($request)) return [];
        return ['mdDashboardLink' => new \PKP\components\forms\FieldHTML('mdDashboardLink', [
            'label' => __('plugins.themes.meridian.appearance'),
            'description' => '<p>' . htmlspecialchars(__('plugins.themes.meridian.appearance.text')) . '</p><p><a class="pkpButton" href="' . htmlspecialchars(Dashboard::url($request, $this)) . '">' . htmlspecialchars(__('plugins.themes.meridian.open')) . '</a></p>',
        ])];
    }


    public function getActions($request, $verb)
    {
        $a = parent::getActions($request, $verb);
        if (!$this->getEnabled() || !$request->getContext()) return $a;
        $link = Compat::cls('LinkAction'); $go = Compat::cls('RedirectAction');
        array_unshift($a, new $link('meridianDashboard', new $go(Dashboard::url($request, $this)), __('plugins.themes.meridian.dashboard'), null));
        return $a;
    }

    public function manage($args, $request)
    {
        if (strpos((string) $request->getUserVar('verb'), 'md') === 0) (new Dashboard($this))->handle($request);
        return parent::manage($args, $request);
    }
}
