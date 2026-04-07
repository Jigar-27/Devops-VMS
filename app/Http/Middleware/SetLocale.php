<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $availableLocales = ['en', 'hi', 'gu'];

        // ADMIN → use database language
        if (auth()->check() && auth()->user()->language) {

            $locale = auth()->user()->language;

            session()->put('locale', $locale);
        }

        // VISITOR or GUEST → use session language
        elseif (session()->has('locale')) {

            $locale = session('locale');
        }
        else {

            $locale = config('app.locale');
        }

        if (!in_array($locale, $availableLocales)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}

