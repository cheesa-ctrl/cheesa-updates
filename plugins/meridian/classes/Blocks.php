<?php

/**
 * Blocks made with the Custom Block Manager plugin, edited from the dashboard.
 * The data stays where that plugin keeps it. Names: cb.title.NAME, cb.content.NAME (@fr_CA = other language), cb.show.NAME
 */

namespace Meridian;

class Blocks
{

    const FIELDS = ['title' => 'blockTitle', 'content' => 'blockContent', 'show' => 'showName'];

    private static function dao() { return Compat::dao('PluginSettingsDAO'); }

    public static function manager($cid) {
        $p = (Compat::cls('PluginRegistry'))::getPlugin('generic', 'customblockmanagerplugin');
        return $p && $p->getEnabled($cid) ? $p : null;
    }

    /** @return string[]|null null = the plugin is off */
    public static function names($cid) {
        if (!($m = self::manager($cid))) return null;
        return array_values(array_filter((array) $m->getSetting($cid, 'blocks'), function ($n) { return is_string($n) && $n !== ''; }));
    }

    private static function texts($c, $name, $field) {
        $v = self::dao()->getSetting((int) $c->getId(), $name, self::FIELDS[$field]);
        return is_array($v) ? $v : ((string) $v === '' ? [] : [$c->getPrimaryLocale() => (string) $v]);
    }

    public static function values($c, $langs, $only = null) {
        $out = [];
        foreach ((array) self::names((int) $c->getId()) as $n) {
            if ($only !== null && $n !== $only) continue;
            foreach (['title', 'content'] as $f) {
                $v = self::texts($c, $n, $f);
                foreach ($langs as $l) $out["cb.$f.$n" . ($l === $c->getPrimaryLocale() ? '' : '@' . $l)] = (string) ($v[$l] ?? '');
            }
            $out["cb.show.$n"] = (bool) self::dao()->getSetting((int) $c->getId(), $n, 'showName');
        }
        return $out;
    }

    public static function key($c, $langs, $key) {
        if (!preg_match('/^cb\.(title|content|show)\.(.+)$/s', $key, $m)) return null;
        $names = (array) self::names((int) $c->getId());
        if (in_array($m[2], $names, true)) return [$m[1], $m[2], $c->getPrimaryLocale()];
        $i = strrpos($m[2], '@');
        if (!$i || $m[1] === 'show') return null;
        $n = substr($m[2], 0, $i); $l = substr($m[2], $i + 1);
        return in_array($n, $names, true) && in_array($l, $langs, true) ? [$m[1], $n, $l] : null;
    }

    /** Changes merged with what is saved. */
    public static function merge($c, $langs, $set) {
        $out = [];
        foreach ($set as $key => $v) {
            if (strpos($key, 'cb.') !== 0 || !($k = self::key($c, $langs, $key))) continue;
            list($f, $n, $l) = $k; $s = self::FIELDS[$f];
            if ($f === 'show') { $out[$n][$s] = $v ? '1' : null; continue; }
            if (!isset($out[$n][$s])) $out[$n][$s] = self::texts($c, $n, $f);
            $out[$n][$s][$l] = (string) $v;
        }
        return $out;
    }

    public static function problem($c, $merged, $max) {
        foreach ($merged as $n => $s) {
            if (isset($s['blockTitle']) && trim((string) ($s['blockTitle'][$c->getPrimaryLocale()] ?? '')) === '') return 'The custom block "' . $n . '" needs a title. You can hide the title on the site.';
            foreach (['blockTitle', 'blockContent'] as $f) if (isset($s[$f]) && max(strlen(json_encode($s[$f])), strlen(serialize($s[$f]))) > $max) return 'The text of the custom block "' . $n . '" is too long to store.';
        }
        return null;
    }

    public static function save($cid, $merged) {
        foreach ($merged as $n => $s) foreach ($s as $f => $v) self::dao()->updateSetting($cid, $n, $f, $v);
    }

    public static function create($c, $title, $taken) {
        $cid = (int) $c->getId(); $m = self::manager($cid); $names = self::names($cid);
        $n = trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), 0, 50), '-');
        if ($n === '' || in_array($n, $names, true) || isset($taken[$n]) || self::dao()->getPluginSettings($cid, $n)) $n = ($n === '' ? 'block' : $n) . '-' . uniqid();
        $names[] = $n;
        $m->updateSetting($cid, 'blocks', $names);
        self::dao()->updateSetting($cid, $n, 'enabled', true, 'bool');
        self::save($cid, [$n => ['blockTitle' => [$c->getPrimaryLocale() => $title], 'blockContent' => [$c->getPrimaryLocale() => ''], 'showName' => '1']]);
        return $n;
    }

    public static function delete($cid, $name) {
        self::manager($cid)->updateSetting($cid, 'blocks', array_values(array_diff(self::names($cid), [$name])));
        self::dao()->deleteSettingsByPlugin($cid, $name);
    }

    /** A copy of the block with unsaved content, only for the preview. */
    public static function preview($plugin, $draft) {
        if (!preg_match('/(^|\\\\)CustomBlockPlugin$/', get_class($plugin))) return $plugin;
        if (!class_exists('Meridian\CustomBlockBase', false)) class_alias(get_class($plugin), 'Meridian\CustomBlockBase');
        return new class($plugin, $draft) extends CustomBlockBase {
            private $_chDraft;
            public function __construct($p, $draft) { $this->_chDraft = $draft; parent::__construct($p->getName(), $p->getManagerPlugin()); $this->pluginPath = $p->getPluginPath(); $this->pluginCategory = $p->getCategory(); }
            public function getSetting($contextId, $name) { return array_key_exists($name, $this->_chDraft) ? $this->_chDraft[$name] : parent::getSetting($contextId, $name); }
        };
    }
}
