<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserCollectionController;
use Illuminate\Support\Facades\Route;

Route::apiResource('media', MediaController::class)->parameters([
    'media' => 'media'
]);

Route::prefix('users/{user}/collection')->group(function () {
    Route::get('/', [UserCollectionController::class, 'index'])->name('users.collection.index');
    Route::post('/', [UserCollectionController::class, 'store'])->name('users.collection.store');
    Route::delete('/{media}', [UserCollectionController::class, 'destroy'])->name('users.collection.destroy');
});
