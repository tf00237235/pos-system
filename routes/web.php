<?php

use App\Http\Controllers\ReceiptController;
use App\Livewire\Pos\Terminal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('pos') : redirect('/admin/login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pos', Terminal::class)->name('pos');
    Route::get('/pos/receipt/{sale}', ReceiptController::class)->name('pos.receipt');
});
