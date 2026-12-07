<?php

namespace App\Support;

class Countries
{
    /** @return array<string,string> English name => name in the current locale */
    public static function options(): array
    {
        $all = config('countries');
        $out = [];
        foreach ($all as $en => $ar) {
            $out[$en] = app()->getLocale() === 'ar' ? $ar : $en;
        }
        asort($out);

        return $out;
    }

    public static function label(?string $english): ?string
    {
        if ($english === null) {
            return null;
        }

        return app()->getLocale() === 'ar' ? (config('countries')[$english] ?? $english) : $english;
    }
}
