<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

/**
 * Whitelist-based HTML sanitizer for administrator-written notes.
 * Allows a safe educational subset (headings, lists, tables, links, images,
 * code blocks, basic formatting); strips scripts, events, styles and
 * dangerous URLs.
 */
final class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p','br','hr','h1','h2','h3','h4','h5','h6',
        'strong','b','em','i','u','sup','sub','blockquote',
        'ul','ol','li','table','thead','tbody','tr','th','td',
        'a','img','code','pre','span','div','figure','figcaption','hr',
    ];

    public static function sanitize(string $html): string
    {
        if (trim($html) === '') return '';

        // Remove script/style/iframe/object/embed blocks entirely
        $html = preg_replace('~<(script|style|iframe|object|embed|form|input|button)\b[^>]*>.*?</\1>~is', '', $html) ?? '';
        $html = preg_replace('~<(script|style|iframe|object|embed|form|input|button)\b[^>]*/?>~i', '', $html) ?? '';
        // Strip comments
        $html = preg_replace('~<!--.*?-->~s', '', $html) ?? '';

        // Iterate tags, keeping only whitelisted ones with safe attributes
        $html = preg_replace_callback('~<(/?)([a-zA-Z0-9]+)([^>]*)>~', function ($m) {
            $closing = $m[1] === '/';
            $tag = strtolower($m[2]);
            $attrs = $m[3];
            if (!in_array($tag, self::ALLOWED_TAGS, true)) return '';

            if ($closing) return '</' . $tag . '>';

            $safeAttrs = '';
            if (preg_match_all('~([a-zA-Z\-]+)\s*=\s*("|\')(.*?)\2~', $attrs, $am, PREG_SET_ORDER)) {
                foreach ($am as $a) {
                    $name = strtolower($a[1]);
                    $value = htmlspecialchars(html_entity_decode($a[3], ENT_QUOTES), ENT_QUOTES);
                    $ok = false;
                    if ($tag === 'a' && in_array($name, ['href', 'title', 'target'], true)) $ok = true;
                    if ($tag === 'img' && in_array($name, ['src', 'alt', 'width', 'height'], true)) $ok = true;
                    if ($name === 'colspan' || $name === 'rowspan') $ok = is_numeric($a[3]);
                    if (!$ok) continue;
                    if (in_array($name, ['href', 'src'], true)) {
                        $url = html_entity_decode($a[3], ENT_QUOTES);
                        if (preg_match('~^\s*(javascript|data|vbscript)\s*:~i', $url)) continue;
                    }
                    if ($name === 'target') $value = '_blank';
                    $safeAttrs .= ' ' . $name . '="' . $value . '"';
                }
            }
            if ($tag === 'a') $safeAttrs .= ' rel="noopener noreferrer"';
            return '<' . $tag . $safeAttrs . '>';
        }, $html) ?? '';

        // Final pass: catch stray script injections without tags
        $html = str_ireplace(['javascript:', 'vbscript:', 'on\w+='], '', $html);
        $html = preg_replace('~on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')~i', '', $html) ?? '';

        return trim($html);
    }
}
