<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->role->isAdmin()
        ? redirect()->route('admin.tickets.index')
        : redirect()->route('tickets.index');
})->name('home');

require __DIR__.'/auth.php';
