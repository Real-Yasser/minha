<?php

use Illuminate\Support\HtmlString;

if (! function_exists('lt')) {
    /**
     * Escape text and, on an Arabic page, mark mostly-Latin text as English so
     * screen readers use the right voice and the browser sets direction correctly.
     */
    function lt(?string $text): HtmlString
    {
        $text = (string) $text;
        $safe = e($text);
        if (app()->getLocale() === 'ar' && preg_match_all('/[A-Za-z]/', $text) > preg_match_all('/\p{Arabic}/u', $text)) {
            return new HtmlString('<span lang="en" dir="ltr">'.$safe.'</span>');
        }

        return new HtmlString($safe);
    }
}
