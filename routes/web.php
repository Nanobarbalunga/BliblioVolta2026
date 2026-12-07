<?php

use App\Http\Controllers\BookController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('libri', BookController::class)
        ->parameters(['libri' => 'book'])
        ->names('books')
        ->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
