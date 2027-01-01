<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Others\BloxentSeasons\Seasons;

// The drawings: no session, no cookie, kept by the browser for good. A new version has a new address.
Route::get('/bloxent-seasons/{version}/{name}', function (string $version, string $name) {
    abort_unless(is_file($file = __DIR__."/../dist/$name"), 404);

    return response()->file($file, ['Content-Type' => 'text/javascript; charset=utf-8', 'Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
})->where(['version' => '[0-9a-f]{10}', 'name' => '[A-Za-z0-9_-]{1,60}\.js'])->name('bxseasons.file');
Route::post('/bloxent-seasons/mine', function (Request $request) {
    Seasons::choose($request->user(), $request->validate(['off' => ['required', 'boolean']])['off']);

    return response()->noContent();
})->middleware(['web', 'auth', 'throttle:30,1,bxseasons-mine'])->name('bxseasons.mine');
