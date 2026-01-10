<?php

// app/Http/Middleware/Localization.php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

class Localization
{
    public function handle(Request $request, Closure $next)
    {
        // Get the browser's Accept-Language header
        $userLocales = $request->getLanguages();

        // Get the list of locales available in your application
        $availableLocales = Config::get('app.available_locales');

        $detectedLocale = null;

        // Iterate through the user's preferred languages
        foreach ($userLocales as $locale) {
            // Extract the primary language code (e.g., 'en' from 'en-US')
            $langCode = substr($locale, 0, 2);

            // Check if this language is supported by your app
            if (in_array($langCode, $availableLocales)) {
                $detectedLocale = $langCode;
                break; // Found a match, stop searching
            }
        }

        // Set the application locale. Fallback to default if no match found.
        App::setLocale($detectedLocale ?? Config::get('app.locale'));

        return $next($request);
    }
}
