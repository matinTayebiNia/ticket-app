<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Dispatching\Http\Controllers\MockExternalServiceController;

/*
|--------------------------------------------------------------------------
| Mock external service
|--------------------------------------------------------------------------
|
| Stands in for a third-party HTTP endpoint — no session, no CSRF, just a
| shared-secret header (see MockExternalServiceController) and a throttle
| so it isn't an open relay.
|
*/

Route::post('mock-external-service/deliver', MockExternalServiceController::class)
    ->middleware('throttle:60,1')
    ->name('mock-external-service.deliver');
