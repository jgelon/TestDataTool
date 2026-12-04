<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
         $locale = $request->session()->get('locale');
         $availableLocales = config('app.available_locales', []);

         App::setLocale(
             is_string($locale) && in_array($locale, $availableLocales, true)
                 ? $locale
                 : config('app.locale')
         );

        return $next($request);
    }
}
