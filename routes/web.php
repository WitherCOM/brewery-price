<?php

use App\Http\Controllers\BatchBottleController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BatchIngredientController;
use App\Http\Controllers\BottleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/profit', [ProfileController::class, 'updateProfit'])->name('profile.profit.update');
    Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients');
    Route::post('/ingredients/{ingredient}/stock', [IngredientController::class, 'addStock'])->name('ingredients.stock');
    Route::post('/ingredients/{ingredient}/undo', [IngredientController::class, 'undo'])->name('ingredients.undo');
    Route::get('/bottles', [BottleController::class, 'index'])->name('bottles');
    Route::post('/bottles', [BottleController::class, 'store'])->name('bottles.store');
    Route::patch('/bottles/{bottle}', [BottleController::class, 'update'])->name('bottles.update');
    Route::delete('/bottles/{bottle}', [BottleController::class, 'destroy'])->name('bottles.destroy');
    Route::prefix('batches')->group(function () {
        Route::get('/', [BatchController::class, 'index'])->name('batches');
        Route::post('/', [BatchController::class, 'store'])->name('sync_batches');
        Route::get('/{batch}', [BatchController::class, 'show'])->name('batches.show');
        Route::patch('/{batch}/travel-cost', [BatchController::class, 'updateTravelCost'])->name('batches.travel_cost.update');
        Route::put('/{batch}/bottles', [BatchBottleController::class, 'update'])->name('batches.bottles.update');
        Route::post('/{batch}/ingredients', [BatchIngredientController::class, 'store'])->name('batches.ingredients.store');
        Route::patch('/{batch}/ingredients/{batchIngredient}', [BatchIngredientController::class, 'update'])->name('batches.ingredients.update');
        Route::delete('/{batch}/ingredients/{batchIngredient}', [BatchIngredientController::class, 'destroy'])->name('batches.ingredients.destroy');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});
