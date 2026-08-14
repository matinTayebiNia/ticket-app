<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Ticketing\Http\Controllers\Admin\TicketApprovalController;
use Modules\Ticketing\Http\Controllers\Api\TicketAttachmentController;
use Modules\Ticketing\Http\Controllers\Api\TicketController;
use Modules\Ticketing\Http\Middleware\EnsureUserIsAdmin;

/*
|--------------------------------------------------------------------------
| Ticketing API routes
|--------------------------------------------------------------------------
|
| Session-authenticated ("web" group — see TicketingServiceProvider), not
| Sanctum: the Vue app is served same-origin from a Blade shell, so cookie
| auth + CSRF is simpler than a token flow for this project's scope.
|
*/

Route::middleware(['auth'])->prefix('api/v1')->name('api.')->group(function () {
    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('tickets', [TicketController::class, 'store'])
        ->middleware('throttle:ticket-creation')
        ->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('tickets/{ticket}/attachment', TicketAttachmentController::class)->name('tickets.attachment');

    Route::middleware(EnsureUserIsAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('tickets', [TicketApprovalController::class, 'index'])->name('tickets.index');
        Route::post('tickets/bulk-approve', [TicketApprovalController::class, 'bulkApprove'])->name('tickets.bulk-approve');
        Route::post('tickets/{ticket}/approve', [TicketApprovalController::class, 'approve'])->name('tickets.approve');
        Route::post('tickets/{ticket}/reject', [TicketApprovalController::class, 'reject'])->name('tickets.reject');
    });
});
