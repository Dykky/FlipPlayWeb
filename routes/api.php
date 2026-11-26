<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserCollectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - FlipPlay Backend Engine
| Modul 4: Pemrograman Web (Laravel REST API)
|--------------------------------------------------------------------------
*/

// 1. CRUD Standar Media (index, store, show, update, destroy)
// Sesuai Modul 4 Bab 3.2 (Gambar 3.5: Route::apiResource)
Route::apiResource('media', MediaController::class)->parameters([
    'media' => 'media'
]);

// 2. Custom Action Relasi Many-to-Many: Koleksi Media Pengguna
// Sesuai Modul 4 Bab 4.3 (Gambar 4.13: Route tambahan untuk attach/detach)
Route::prefix('users/{user}/collection')->group(function () {
    Route::get('/', [UserCollectionController::class, 'index'])->name('users.collection.index');
    Route::post('/', [UserCollectionController::class, 'store'])->name('users.collection.store');
    Route::delete('/{media}', [UserCollectionController::class, 'destroy'])->name('users.collection.destroy');
});
