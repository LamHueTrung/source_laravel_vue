<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->header('X-Locale')
            ?? $request->query('locale')
            ?? substr((string) $request->header('Accept-Language', 'vi'), 0, 2);

        $locale = in_array($locale, ['vi', 'en'], true) ? $locale : 'vi';
        app()->setLocale($locale);

        return $next($request);
    }
}
