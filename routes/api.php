<?php

use App\Http\Controllers\api\v1\MediaFile\MediaFileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| This file is registered via bootstrap/app.php's `api:` key, which wraps it
| in Laravel's stateless "api" middleware group (no session, no cookies) by
| default. This app has no token guard — everything here is session
| authenticated — so every group below wraps itself in "web" explicitly.
|
| Ticketing/Dispatching register their own routes via their service
| providers (loadRoutesFrom) instead of this file, keeping each module
| self-contained — see Modules/Ticketing/Http/routes/api.php.
|
*/

Route::middleware('web')->group(function () {
    // The `api:` key in bootstrap/app.php already prepends "/api" to every
    // route in this file, so the prefix here starts at "v1/...".
    Route::prefix('v1/media-files')
        ->name('media-files.')
        ->controller(MediaFileController::class)
        ->group(function () {
            Route::get('preview', 'preview')->name('preview')->middleware('signed');
            Route::get('download', 'download')->name('download')->middleware('signed');

            Route::middleware('auth')->group(function () {
                Route::post('', 'store')->name('store');
                Route::post('create-upload-url', 'createUploadUrl')->name('create-upload-url');
                Route::post('upload-done', 'uploadDone')->name('upload-done');
            });
        });
});
