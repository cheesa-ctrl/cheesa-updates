<?php

/**
 * Differences between OJS 3.2, 3.3, 3.4 and 3.5 in one place.
 */

namespace Meridian;

class Compat
{
    const MAP = [
        'Application' => 'APP\core\Application', 'PluginRegistry' => 'PKP\plugins\PluginRegistry', 'DAORegistry' => 'PKP\db\DAORegistry',
        'PublicFileManager' => 'APP\file\PublicFileManager', 'Core' => 'PKP\core\Core', 'TemplateManager' => 'APP\template\TemplateManager',
        'LinkAction' => 'PKP\linkAction\LinkAction', 'RedirectAction' => 'PKP\linkAction\request\RedirectAction',
    ];
    const IMPORT = ['PublicFileManager' => 'classes.file.PublicFileManager', 'LinkAction' => 'lib.pkp.classes.linkAction.LinkAction', 'RedirectAction' => 'lib.pkp.classes.linkAction.request.RedirectAction'];

    /** Class name for this OJS version. */
    public static function cls($n)
    {
        if (class_exists('\\' . self::MAP[$n])) return '\\' . self::MAP[$n];
        if (isset(self::IMPORT[$n]) && !class_exists('\\' . $n, false)) \import(self::IMPORT[$n]);
        return '\\' . $n;
    }

    /** OJS 3.4 or later. */
    public static function modern() { return class_exists('\PKP\plugins\Hook'); }

    public static function request() { $c = self::cls('Application'); return $c::get()->getRequest(); }

    public static function hook($name, $fn, $first = false)
    {
        if (self::modern()) \PKP\plugins\Hook::add($name, $fn, $first ? 0 : 256);
        else \HookRegistry::register($name, $fn, $first ? 0 : 256);
    }

    public static function pageUrl($request, $page = null, $op = null, $path = null, $params = null)
    {
        return $request->getDispatcher()->url($request, self::modern() ? \PKP\core\PKPApplication::ROUTE_PAGE : ROUTE_PAGE, null, $page, $op, $path, $params);
    }

    public static function componentUrl($request, $component, $op, $params)
    {
        return $request->getDispatcher()->url($request, self::modern() ? \PKP\core\PKPApplication::ROUTE_COMPONENT : ROUTE_COMPONENT, null, $component, $op, null, $params);
    }

    public static function locale()
    {
        return class_exists('\PKP\facades\Locale') ? \PKP\facades\Locale::getLocale() : \AppLocale::getLocale();
    }

    /** @return array locale => name */
    public static function localeNames($codes)
    {
        $out = [];
        if (class_exists('\PKP\facades\Locale')) {
            foreach ($codes as $c) {
                try { $m = \PKP\facades\Locale::getMetadata($c); $out[$c] = $m ? $m->getDisplayName() : $c; } catch (\Throwable $e) { $out[$c] = $c; }
            }
            return $out;
        }
        $all = \AppLocale::getAllLocales();
        foreach ($codes as $c) $out[$c] = $all[$c] ?? $c;
        return $out;
    }

    public static function csrf($request)
    {
        $s = $request->getSession();
        return method_exists($s, 'getCSRFToken') ? $s->getCSRFToken() : $s->token();
    }

    public static function contextService()
    {
        return class_exists('\APP\core\Services') ? \APP\core\Services::get('context') : (class_exists('\Services') ? \Services::get('context') : app()->get('context'));
    }

    /** @return array code => name */
    public static function countries()
    {
        static $out = null;
        if ($out !== null) return $out;
        $out = [];
        try {
            $f = self::modern() ? app(\Sokil\IsoCodes\IsoCodesFactory::class) : new \Sokil\IsoCodes\IsoCodesFactory();
            foreach ($f->getCountries() as $x) $out[$x->getAlpha2()] = Board::SHORT[$x->getAlpha2()] ?? ($x->getLocalName() ?: $x->getName());
        } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); }
        asort($out);
        return $out;
    }
    public static function country($code) { $c = strtoupper((string) $code); return self::countries()[$c] ?? $c; }

    /** The current issue as an object of OJS. */
    public static function currentIssue($cid)
    {
        if (class_exists('\APP\facades\Repo') && method_exists('\APP\facades\Repo', 'issue')) return \APP\facades\Repo::issue()->getCurrent((int) $cid, true);
        $d = self::dao('IssueDAO');
        return $d ? $d->getCurrent((int) $cid, true) : null;
    }

    public static function notFound($request)
    {
        $d = $request->getDispatcher();
        if (method_exists($d, 'handle404')) $d->handle404();
        throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    public static function filesPath($cid) { $c = self::cls('PublicFileManager'); return (new $c())->getContextFilesPath((int) $cid); }
    public static function baseDir() { $c = self::cls('Core'); return $c::getBaseDir(); }
    public static function now() { $c = self::cls('Core'); return $c::getCurrentDate(); }
    public static function dao($n) { $c = self::cls('DAORegistry'); return $c::getDAO($n); }

    public static function select($sql, $args)
    {
        try {
            if (self::modern()) $r = \Illuminate\Support\Facades\DB::select($sql, $args);
            else {
                // OJS 3.2 connects its query builder only when one of its own is made
                try { $db = \Illuminate\Database\Capsule\Manager::connection(); } catch (\Error $e) { new \APP\Services\QueryBuilders\SubmissionQueryBuilder(); $db = \Illuminate\Database\Capsule\Manager::connection(); }
                $r = $db->select($sql, $args);
            }
            return array_map(function ($x) { return (array) $x; }, (array) $r);
        } catch (\Throwable $e) { error_log('Meridian Theme: ' . $e->getMessage()); return []; }
    }
}
