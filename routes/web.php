<?php

use App\Http\Controllers\OmsetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [OmsetController::class, 'index'])->name('omset.index');
    Route::post('/omset', [OmsetController::class, 'store'])->name('omset.store');
    Route::delete('/omset/bulk', [OmsetController::class, 'bulkDestroy'])->name('omset.bulk-destroy');
    Route::delete('/omset/{entry}', [OmsetController::class, 'destroy'])->name('omset.destroy');
    Route::get('/omset/export', [OmsetController::class, 'export'])->name('omset.export');
    Route::put('/omset/targets', [OmsetController::class, 'updateTargets'])->name('omset.targets.update');

    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
