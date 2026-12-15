<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::resource('libri', BookController::class)
        ->parameters(['libri' => 'book'])
        ->names('books')
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('studenti', StudentController::class)
        ->parameters(['studenti' => 'student'])
        ->names('students')
        ->only(['index', 'store', 'update', 'destroy']);

    Route::get('prestiti', [LoanController::class, 'index'])->name('loans.index');
    Route::post('prestiti', [LoanController::class, 'store'])->name('loans.store');

    Route::get('restituzioni', [LoanController::class, 'returns'])->name('returns.index');
    Route::patch('restituzioni/{loan}', [LoanController::class, 'markReturned'])->name('returns.update');
    Route::get('ritardi', [LoanController::class, 'overdue'])->name('loans.overdue');
});

require __DIR__.'/settings.php';
