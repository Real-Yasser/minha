<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Arabic keyboards type Arabic-Indic digits (٠١٢٣) and the Arabic decimal mark (٫).
 * Turn them into plain digits and "." so dates and numbers validate. Password fields are left alone.
 */
class NormalizeDigits
{
    private const FROM = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫'];
    private const TO = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];

    public function handle(Request $request, Closure $next): Response
    {
        $request->merge($this->walk($request->all()));

        return $next($request);
    }

    private function walk(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && str_contains(strtolower($key), 'password')) {
                continue;
            }
            if (is_array($value)) {
                $data[$key] = $this->walk($value);
            } elseif (is_string($value) && preg_match('/[٠-٩۰-۹٫]/u', $value)) {
                $data[$key] = $this->isNumericLike($key) ? str_replace(self::FROM, self::TO, $value) : $value;
            }
        }

        return $data;
    }

    /** Only fields that hold numbers or dates: free text keeps its Arabic digits. */
    private function isNumericLike(int|string $key): bool
    {
        return is_string($key) && (bool) preg_match('/(percent|average|age|date|deadline|due_on|verified|year|min_|max_|^q$|page)/i', $key);
    }
}
