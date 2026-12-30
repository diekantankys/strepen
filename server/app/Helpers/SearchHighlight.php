<?php

namespace App\Helpers;

class SearchHighlight
{
    // Escape a text and make the parts that match the search bold
    public static function html(string $text, ?string $search): string
    {
        if ($search == '') {
            return e($text);
        }

        $parts = preg_split('#('.preg_quote($search, '#').')#iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';
        foreach ($parts as $index => $part) {
            $html .= $index % 2 == 1 ? '<b>'.e($part).'</b>' : e($part);
        }

        return str_replace(' ', '&nbsp;', $html);
    }
}
