<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('lang:build', function () {
    $table = require lang_path('translations.php');
    foreach (['zh_CN' => 0, 'zh_TW' => 1, 'ms' => 2, 'vi' => 3] as $locale => $i) {
        $out = [];
        foreach ($table as $en => $row) {
            $out[$en] = $row[$i] ?? $en;
        }
        file_put_contents(lang_path("$locale.json"), json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->info("lang/$locale.json: ".count($out).' strings');
    }
})->purpose('Build lang/*.json from lang/translations.php');
