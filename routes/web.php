<?php

use App\Http\Controllers\OmsetController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Rute yang dilindungi (Hanya bisa diakses jika login)
Route::middleware('auth')->group(function () {
    // Rute Omset Anda
    Route::get('/', [OmsetController::class, 'index'])->name('omset.index');
    Route::post('/omset', [OmsetController::class, 'store'])->name('omset.store');
    Route::delete('/omset/{entry}', [OmsetController::class, 'destroy'])->name('omset.destroy');
    Route::post('/users', [OmsetController::class, 'storeUser'])->name('users.store');

    // Rute Profil bawaan Breeze (untuk ganti nama, email, & password)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::delete('/users/{user}', [OmsetController::class, 'destroyUser'])->name('users.destroy');
});

// Panggil rute autentikasi bawaan Breeze (Login, Logout, dll)
require __DIR__.'/auth.php';