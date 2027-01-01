<?php

/**
 * Pages and blocks are often written for the theme a journal used before: their HTML only holds class names, and the
 * styles are in that theme. This finds the rules for those class names in the themes that are installed, and brings
 * them along in the colours of Meridian. The result is stored, so it stays when the old theme is deleted.
 */

namespace Meridian;

class Carry
{
    const MAX = 48000;
    private static $used = [];

    /** Remember the class names in HTML that the journal wrote. A class with a rule in the same HTML needs nothing. */
    public static function note($html)
    {
        $html = (string) $html;
        if (stripos($html, 'class') === false && stripos($html, ' id') === false) return;
        $own = preg_match_all('#<style\b[^>]*>(.*?)</style#is', $html, $x) ? implode(' ', $x[1]) : '';
        preg_match_all('#<[a-z][^<>]*?\sclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))#i', $html, $m, PREG_SET_ORDER);
        foreach ($m as $a) foreach (preg_split('/\s+/', trim(end($a))) as $t) {
            if (preg_match('/^[a-z][\w-]{2,59}$/i', $t) && !preg_match('/^(pkp_|obj_|cmp_|md-|page_|block_|fa$|fa-|customblock|cd-)/', $t) && !preg_match('/\.' . preg_quote($t, '/') . '(?![\w-])/', $own)) self::$used[$t] = 1;
        }
        // an old theme may also have styled one part by its id
        if (preg_match_all('/<[a-z][^<>]*?\sid\s*=\s*["\']?([a-z][\w-]{3,59})/i', $html, $m)) foreach ($m[1] as $t) if (!preg_match('/^(pkp|md-|customblock|navigation)/i', $t) && !preg_match('/#' . preg_quote($t, '/') . '(?![\w-])/', $own)) self::$used['#' . $t] = 1;
    }

    private static function q($t) { return ($t[0] === '#' ? '\\#' . preg_quote(substr($t, 1), '/') : '\\.' . preg_quote($t, '/')) . '(?![\\w-])'; }

    /** The rules for this page. */
    public static function css($plugin, $cid, $save)
    {
        if (!self::$used) return '';
        $root = dirname(__DIR__, 2); $me = dirname(__DIR__);
        $own = []; foreach (['meridian', 'widgets'] as $f) if (preg_match_all('/\.([a-z][\w-]+)/i', (string) @file_get_contents($me . '/styles/' . $f . '.css'), $m)) $own += array_flip($m[1]);
        // names of Bootstrap that meridian.js and meridian.css already arrange
        $own += array_flip(['dropdown', 'dropdown-menu', 'dropdown-toggle', 'dropdown-item', 'nav', 'nav-item', 'nav-link', 'container', 'container-fluid', 'clearfix', 'active', 'open', 'show']);
        $used = array_keys(array_diff_key(self::$used, $own)); sort($used);
        if (!$used) return '';
        $dirs = array_values(array_filter((array) glob($root . '/*', GLOB_ONLYDIR), function ($d) use ($me) { return basename($d) !== 'default' && realpath($d) !== realpath($me); }));
        $sig = ''; foreach ($dirs as $d) $sig .= basename($d) . @filemtime($d . '/version.xml') . ';';
        $sig = md5($sig . $plugin->mdVersion());
        $st = (string) $plugin->getSetting($cid, 'carryStore');
        if ($st === '') $st = str_replace('--oc-', '--md-', (string) (Compat::select("SELECT setting_value FROM plugin_settings WHERE plugin_name = 'octavothemeplugin' AND setting_name = 'carryStore' AND context_id = ?", [(int) $cid])[0]['setting_value'] ?? ''));
        $st = json_decode($st, true);
        if (!is_array($st) || !isset($st['seen'], $st['from'])) $st = ['sig' => '', 'seen' => [], 'from' => []];
        if (array_diff($used, $st['seen']) || $st['sig'] !== $sig) {
            $st['seen'] = array_slice(array_values(array_unique(array_merge($st['seen'], $used))), -600);
            $st['from'] = self::find($dirs, $st['seen'], $st['from']); $st['sig'] = $sig;
            if ($save) $plugin->updateSetting($cid, 'carryStore', json_encode($st), 'string');
        }
        $out = '';
        foreach ($st['from'] as $f) if (array_intersect($used, $f['has'])) $out .= $f['css'];
        $s = $plugin->mdSettings(); $c = ['p' => View::full($s->get('primary')), 'a' => View::full($s->get('accent'))];
        return preg_replace_callback('/%%([pa])(-?\d+)%%/', function ($m) use ($c) { return View::mix($c[$m[1]], $m[2] < 0 ? '#000000' : '#ffffff', abs((int) $m[2]) / 100); }, $out);
    }

    /** theme => [class names, rules]. What came from a theme that is gone is kept. */
    private static function find($dirs, $want, $old)
    {
        $from = []; $here = array_map('basename', $dirs); $size = 0;
        foreach ($old as $n => $f) if (!in_array((string) $n, $here, true)) { $from[$n] = $f; $want = array_diff($want, $f['has']); $size += strlen($f['css']); }
        $sheets = []; $rank = [];
        foreach ($dirs as $d) {
            $css = []; $has = [];
            foreach (array_merge((array) glob($d . '/*.css'), (array) glob($d . '/*/*.css'), (array) glob($d . '/*/*/*.css')) as $f) {
                if (filesize($f) > 1500000) continue;
                $c = (string) @file_get_contents($f);
                $hit = array_filter($want, function ($t) use ($c) { return strpos($c, $t) !== false && preg_match('/' . self::q($t) . '/', $c); });
                if ($hit) { $css[$f] = $c; $has = array_unique(array_merge($has, $hit)); }
            }
            if ($has) { $n = basename($d); $sheets[$n] = [$d, $css, $has]; $rank[$n] = count($has); }
        }
        arsort($rank);
        foreach ($rank as $n => $_) {
            $take = array_intersect($sheets[$n][2], $want);
            if (!$take) continue;
            $want = array_diff($want, $take); $out = ''; $vars = []; $anim = [];
            foreach ($sheets[$n][1] as $file => $c) {
                $c = preg_replace('#/\*.*?\*/#s', '', $c); $base = self::url($file); $tree = self::rules($c);
                $out .= self::pick($tree, '/' . implode('|', array_map([self::class, 'q'], $take)) . '/', self::MAX - $size - strlen($out), $base);
                self::defs($tree, $vars, $anim);
            }
            if ($out === '') continue;
            foreach ($anim as $k => $a) if (preg_match('/animation[^;}]*\b' . preg_quote($k, '/') . '\b/', $out) && strlen($a) < 3000) $out .= $a;
            $root = self::colours($out, $vars); $css = $root . $out; $size += strlen($css);
            $from[$n] = ['has' => array_values($take), 'css' => str_ireplace('</style', '', $css)];
        }
        return $from;
    }

    private static function url($file)
    {
        $root = dirname(__DIR__, 4); $f = str_replace('\\', '/', substr(dirname($file), strlen($root)));
        return Compat::request()->getBaseUrl() . $f . '/';
    }

    /** [selector or at-rule, body], read with a small scanner that knows strings and url(). */
    private static function rules($c)
    {
        $out = []; $n = strlen($c); $i = 0; $start = 0; $depth = 0; $head = ''; $body = 0;
        while ($i < $n) {
            $i += strcspn($c, "{};\"'(", $i);
            if ($i >= $n) break;
            $ch = $c[$i];
            if ($ch === '"' || $ch === "'") { for ($i++; $i < $n && $c[$i] !== $ch; $i++) if ($c[$i] === '\\') $i++; }
            elseif ($ch === '(' && $i > 2 && strtolower(substr($c, $i - 3, 3)) === 'url' && preg_match('/\G\(\s*[^"\'\s)]/', $c, $m, 0, $i)) $i = strpos($c, ')', $i) ?: $n;
            elseif ($ch === ';' && !$depth) $start = $i + 1;
            elseif ($ch === '{') { if (!$depth++) { $head = trim(substr($c, $start, $i - $start)); $body = $i + 1; } }
            elseif ($ch === '}') { if ($depth && !--$depth) $out[] = [$head, trim(substr($c, $body, $i - $body))]; if (!$depth) $start = $i + 1; }
            $i++;
        }
        return $out;
    }

    private static function pick($rules, $re, $room, $base)
    {
        $out = '';
        foreach ($rules as $r) {
            $add = '';
            if ($r[0] !== '' && $r[0][0] === '@') {
                if (preg_match('/^@(media|supports|container|layer)\b/i', $r[0]) && preg_match($re, $r[1]) && ($in = self::pick(self::rules($r[1]), $re, $room - strlen($out), $base)) !== '') $add = (stripos($r[0], '@layer') === 0 ? $in : $r[0] . '{' . $in . '}');
            } elseif (preg_match($re, $r[0])) {
                // only the selectors that name one of the classes; "body.old-theme .box" becomes ".box"
                $sel = [];
                foreach (preg_split('/,(?![^(]*\))/', $r[0]) as $s) if (preg_match($re, $s)) $sel[] = trim(preg_replace('/^\s*(?:(?:html|body)[^\s>]*(?:\s*>\s*|\s+))+(?=\S)/i', '', $s));
                $b = preg_replace_callback('#url\(\s*(["\']?)(?!["\']?(?:data:|https?:|/|\#))([^"\')]+)\1\s*\)#i', function ($m) use ($base) { return 'url("' . $base . $m[2] . '")'; }, $r[1]);
                if ($sel) $add = implode(',', $sel) . '{' . $b . '}';
            }
            if (strlen($out) + strlen($add) > $room) break;
            $out .= $add;
        }
        return $out;
    }

    private static function hsl($hex)
    {
        $x = View::full($hex); $r = hexdec(substr($x, 1, 2)) / 255; $g = hexdec(substr($x, 3, 2)) / 255; $b = hexdec(substr($x, 5, 2)) / 255;
        $max = max($r, $g, $b); $min = min($r, $g, $b); $d = $max - $min; $l = ($max + $min) / 2;
        if ($d == 0) return [0, 0, $l];
        $h = $max === $r ? fmod(($g - $b) / $d + 6, 6) : ($max === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
        return [$h * 60, $d / (1 - abs(2 * $l - 1)), $l];
    }

    private static function defs($rules, &$vars, &$anim)
    {
        foreach ($rules as $r) {
            if (preg_match('/^@(?:-webkit-)?keyframes\s+([\w-]+)/i', $r[0], $m)) $anim[$m[1]] = $r[0] . '{' . $r[1] . '}';
            elseif (preg_match('/^(?::root|html|body)[^\s>,]*$/i', $r[0]) && preg_match_all('/(--[\w-]+)\s*:\s*([^;]+)/', $r[1], $m, PREG_SET_ORDER)) foreach ($m as $x) $vars += [$x[1] => trim($x[2])];
        }
    }

    /** The variables that the old theme set for the whole page: its main colours and fonts become those of Meridian. */
    private static function colours(&$css, $vars)
    {
        $map = ['on-(accent|secondary)' => 'on-a', 'on-(primary|navy|main|brand)' => 'on-p', 'navy|primary|main|brand|theme' => 'p', 'accent|secondary|highlight' => 'a', 'line|border' => 'line', 'muted|mut' => 'mut', 'ink|text' => 'ink'];
        $out = []; $todo = $css;
        for ($i = 0; $i < 5 && $todo !== ''; $i++) {
            preg_match_all('/var\(\s*(--[\w-]+)/', $todo, $m); $todo = '';
            foreach (array_unique($m[1]) as $v) {
                if (isset($out[$v]) || strpos($v, '--md-') === 0 || preg_match('/(?<![\w-])' . preg_quote($v, '/') . '\s*:/', $css)) continue;
                $x = $vars[$v] ?? ''; $q = preg_quote($v, '/');
                if (preg_match('/font(-family)?\s*:[^;}]*var\(\s*' . $q . '\b(?!-)/', $css) && !preg_match('/mono|code|size|weight/', $v)) $x = 'var(--md-' . (preg_match('/head|title|serif|display/', $v) ? 'head' : 'font') . ')';
                else foreach ($map as $k => $to) if (preg_match('/^--(?:[a-z0-9]+-)*?(?:color-)?(?:' . $k . ')(?:-color)?$/i', $v)) { $x = 'var(--md-' . $to . ')'; break; }
                if ($x === '') continue;
                $out[$v] = $x; $todo .= $x . ' ';
            }
        }
        // colours written out in the rules: shades of the old main colours become shades of the new ones
        $base = [];
        foreach ($out as $v => $x) if (preg_match('/^var\(--md-([pa])\)$/', $x, $m) && !isset($base[$m[1]])) {
            $old = preg_match('/^#[0-9a-f]{3,6}$/i', $vars[$v] ?? '') ? $vars[$v] : (preg_match('/var\(\s*' . preg_quote($v, '/') . '\s*,\s*(#[0-9a-f]{3,6})\b/i', $css, $y) ? $y[1] : '');
            if ($old !== '' && ($h = self::hsl($old))[1] > .25) $base[$m[1]] = $h;
        }
        if ($base) $css = preg_replace_callback('/(?<=[\s:,(])#(?:[0-9a-f]{6}|[0-9a-f]{3})\b(?![^{}]*\{)/i', function ($m) use ($base) {
            $h = self::hsl($m[0]); if ($h[1] < .18) return $m[0];
            foreach ($base as $k => $b) { $d = abs($h[0] - $b[0]); if (min($d, 360 - $d) <= 20) { $l = $h[2] >= $b[2] ? ($h[2] - $b[2]) / max(.01, 1 - $b[2]) : ($h[2] - $b[2]) / max(.01, $b[2]); if ($l > 0 && $l < .6) $l /= 2; return '%%' . $k . (int) round($l * 100) . '%%'; } }
            return $m[0];
        }, $css);
        $s = ''; foreach ($out as $k => $x) $s .= $k . ':' . $x . ';';
        return $s === '' ? '' : ':root{' . $s . '}';
    }
}
