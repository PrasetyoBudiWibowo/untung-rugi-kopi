<?php

use App\Http\Controllers\IngredientController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ProcessingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'home.page_home')->name('home');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Halaman (Blade)
    Route::get('ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::get('ingredients/create', [IngredientController::class, 'create'])->name('ingredients.create');
    Route::get('ingredients/{ingredient}', [IngredientController::class, 'show'])->name('ingredients.show');
    Route::get('ingredients/{ingredient}/edit', [IngredientController::class, 'edit'])->name('ingredients.edit');

    // Aksi (JSON)
    Route::post('ingredients', [IngredientController::class, 'createIngredient'])->name('ingredients.store');
    Route::put('ingredients/{code}', [IngredientController::class, 'updateIngredient'])->name('ingredients.update');
    Route::post('ingredients/{code}/activate', [IngredientController::class, 'activateIngredient'])->name('ingredients.activate');
    Route::post('ingredients/{code}/deactivate', [IngredientController::class, 'deactivateIngredient'])->name('ingredients.deactivate');

    // Pembelian: halaman (Blade)
    Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');

    // Pembelian: aksi (JSON)
    Route::post('purchases', [PurchaseController::class, 'createPurchase'])->name('purchases.store');
    Route::put('purchases/{code}', [PurchaseController::class, 'updatePurchase'])->name('purchases.update');
    Route::post('purchases/{code}/cancel', [PurchaseController::class, 'cancelPurchase'])->name('purchases.cancel');

    // Pengolahan: halaman (Blade)
    Route::get('processings', [ProcessingController::class, 'index'])->name('processings.index');
    Route::get('processings/create', [ProcessingController::class, 'create'])->name('processings.create');
    Route::get('processings/{processing}', [ProcessingController::class, 'show'])->name('processings.show');
    Route::get('processings/{processing}/edit', [ProcessingController::class, 'edit'])->name('processings.edit');

    // Pengolahan: aksi (JSON)
    Route::post('processings', [ProcessingController::class, 'createProcessing'])->name('processings.store');
    Route::put('processings/{code}', [ProcessingController::class, 'updateProcessing'])->name('processings.update');
    Route::post('processings/{code}/cancel', [ProcessingController::class, 'cancelProcessing'])->name('processings.cancel');
});
