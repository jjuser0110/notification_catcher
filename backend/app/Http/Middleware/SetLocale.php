<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public const LOCALES = [
        'en' => 'English',
        'zh_CN' => '简体中文',
        'zh_TW' => '繁體中文',
        'ms' => 'Bahasa Melayu',
        'vi' => 'Tiếng Việt',
    ];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->locale ?: $request->session()->get('locale', config('app.locale'));

        if (! array_key_exists($locale, self::LOCALES)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
