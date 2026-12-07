<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserCollectionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES (Dapat diakses tanpa token JWT)
|--------------------------------------------------------------------------
*/

// Autentikasi publik: register & login
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Katalog media publik (hanya baca)
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES (Wajib menyertakan Bearer Token JWT: auth:api)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:api')->group(function () {
    // Endpoint autentikasi terproteksi
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // Koleksi pribadi pengguna (dapat diakses oleh user dan creator)
    Route::prefix('users/{user}/collection')->group(function () {
        Route::get('/', [UserCollectionController::class, 'index'])->name('users.collection.index');
        Route::post('/', [UserCollectionController::class, 'store'])->name('users.collection.store');
        Route::delete('/{media}', [UserCollectionController::class, 'destroy'])->name('users.collection.destroy');
    });

    // CREATOR STUDIO (Hanya dapat diakses oleh role 'creator')
    Route::prefix('creator')->middleware('role:creator')->group(function () {
        Route::apiResource('media', MediaController::class)
            ->parameters(['media' => 'media'])
            ->names('creator.media');
    });

    // Operasi write pada /api/media juga dibatasi hanya untuk role 'creator'
    Route::middleware('role:creator')->group(function () {
        Route::apiResource('media', MediaController::class)
            ->except(['index', 'show'])
            ->parameters(['media' => 'media']);
    });
});
