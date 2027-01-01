<?php

/**
 * Makes HTML that the journal wrote itself safe for the layout: a missing or extra closing tag must not move the
 * sidebar or the footer, and sizes given as attributes must keep working.
 */

namespace Meridian;

class Html
{
    /** Elements that always need a closing tag. Others, such as p and li, are closed by the browser. */
    const TAGS = 'div|section|article|main|aside|header|footer|nav|table|ul|ol|dl|a|span|b|strong|em|i|u|small|center|font|h1|h2|h3|h4|h5|h6|blockquote|details|figure|form|button|iframe|select|textarea';

    public static function balance($html)
    {
        $html = (string) $html;
        if (strpos($html, '<') === false) return $html;
        $skip = '<!--.*?-->|<(script|style|textarea|title)\b[^>]*>.*?</\1\s*>';
        // a comment, script or style that never ends would swallow the rest of the page
        $rest = preg_replace('#' . $skip . '#is', '', $html);
        if ($rest === null) return $html;
        if (preg_match('#<!--|<(script|style|textarea|title)\b[^>]*>#i', $rest, $m)) $html .= $m[0] === '<!--' ? '-->' : '</' . $m[1] . '>';
        $out = ''; $stack = []; $at = 0;
        preg_match_all('#' . $skip . '|<(/?)(' . self::TAGS . ')(?=[\s/>])(?:"[^"]*"|\'[^\']*\'|[^\'">])*>#is', $html, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($all as $m) {
            $out .= substr($html, $at, $m[0][1] - $at); $at = $m[0][1] + strlen($m[0][0]);
            if (empty($m[3][0])) { $out .= $m[0][0]; continue; }
            $t = strtolower($m[3][0]);
            if ($m[2][0] !== '/') { $out .= $m[0][0]; $stack[] = $t; continue; }
            if (!in_array($t, $stack, true)) {
                // h2 closed as h3 and the like: the browser closes the open heading
                $top = end($stack);
                if (preg_match('/^h[1-6]$/', $t) && preg_match('/^h[1-6]$/', (string) $top)) { array_pop($stack); $out .= '</' . $top . '>'; }
                continue;
            }
            while (($o = array_pop($stack)) !== $t) $out .= '</' . $o . '>';
            $out .= '</' . $t . '>';
        }
        $out .= substr($html, $at);
        // text such as "<div" without its end
        if (preg_match('#<[a-z/][^<>]*$#i', $out)) $out .= '>';
        while ($stack) $out .= '</' . array_pop($stack) . '>';
        return $out;
    }

    /** width="120" on a picture is weaker than any style sheet, so it is passed on as a variable (see meridian.css). */
    public static function sizes($html)
    {
        return preg_replace_callback('#<(img|iframe)\b((?:"[^"]*"|\'[^\']*\'|[^\'">])*)>#i', function ($m) {
            $a = $m[2]; $g = function ($n) use ($a) { return preg_match('#(?:^|\s)' . $n . '\s*=\s*["\']?\s*(\d+(?:\.\d+)?)(%|px)?\s*["\'\s/]?#i', $a . ' ', $x) ? [$x[1], ($x[2] ?? '') === '%' ? '%' : 'px'] : null; };
            $w = $g('width'); $h = $g('height'); $v = ''; $img = strtolower($m[1]) === 'img';
            if (!$w && !$h || strpos($a, '--md-i') !== false) return $m[0];
            if ($img) {
                if ($w) $v = '--md-iw:' . $w[0] . $w[1] . ';'; elseif ($h[1] === 'px') $v = '--md-ih:' . $h[0] . 'px;';
                if ($w && $h && $w[1] === 'px' && $h[1] === 'px' && $h[0] > 0) $v .= '--md-ir:' . $w[0] . '/' . $h[0] . ';';
            } elseif ($w && $h && $w[1] === 'px' && $h[1] === 'px' && $h[0] > 0 && preg_match('#youtube|youtu\.be|vimeo|dailymotion#i', $a)) $v = '--md-iw:' . $w[0] . 'px;--md-ir:' . $w[0] . '/' . $h[0] . ';';
            if ($v === '') return $m[0];
            if (preg_match('#\sstyle\s*=\s*(["\'])#i', $a)) return '<' . $m[1] . preg_replace('#(\sstyle\s*=\s*["\'])#i', '${1}' . $v, $a, 1) . '>';
            return '<' . $m[1] . ' style="' . $v . '"' . $a . '>';
        }, $html) ?? $html;
    }

    public static function zone($html) { return '<div class="md-html">' . self::balance($html) . '</div>'; }

    /** Has its own colours or layout, so it was made for a light page. */
    public static function designed($html) { return (bool) preg_match('#<(style|table|font)\b|\s(style|bgcolor|class|color)\s*=#i', (string) $html); }
}
