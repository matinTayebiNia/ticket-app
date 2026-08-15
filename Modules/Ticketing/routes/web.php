<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Ticketing\Http\Controllers\Web\TicketPageController;

/*
|--------------------------------------------------------------------------
| Ticketing web (page-shell) routes
|--------------------------------------------------------------------------
|
| Render a Blade shell only — no ticket data. The mounted Vue app fetches
| everything from Modules/Ticketing/routes/api.php. See CLAUDE.md §2.5.
|
*/

Route::middleware(['auth'])->group(function () {
    Route::get('tickets/create', [TicketPageController::class, 'create'])->name('tickets.create');
    Route::get('tickets/{ticket}', [TicketPageController::class, 'show'])->name('tickets.show');
    Route::get('tickets', [TicketPageController::class, 'index'])->name('tickets.index');

    Route::get('admin/tickets/{ticket}', [TicketPageController::class, 'show'])->name('admin.tickets.show');
    Route::get('admin/tickets', [TicketPageController::class, 'adminIndex'])->name('admin.tickets.index');
});
