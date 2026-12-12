<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ProcessingController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\SummaryController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [SummaryController::class, 'index'])->name('home');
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

    // Menu: halaman (Blade)
    Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::get('menus/{menu}', [MenuController::class, 'show'])->name('menus.show');
    Route::get('menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');

    // Menu: aksi (JSON)
    Route::post('menus', [MenuController::class, 'createMenu'])->name('menus.store');
    Route::put('menus/{code}', [MenuController::class, 'updateMenu'])->name('menus.update');
    Route::post('menus/{code}/activate', [MenuController::class, 'activateMenu'])->name('menus.activate');
    Route::post('menus/{code}/deactivate', [MenuController::class, 'deactivateMenu'])->name('menus.deactivate');

    // Resep: halaman (Blade)
    Route::get('menus/{menu}/recipe-items/create', [RecipeController::class, 'create'])->name('recipe-items.create');
    Route::get('recipe-items/{recipeItem}/edit', [RecipeController::class, 'edit'])->name('recipe-items.edit');

    // Resep: aksi (JSON)
    Route::post('menus/{menuCode}/recipe-items', [RecipeController::class, 'createRecipeItem'])->name('recipe-items.store');
    Route::put('recipe-items/{code}', [RecipeController::class, 'updateRecipeItem'])->name('recipe-items.update');
    Route::post('recipe-items/{code}/activate', [RecipeController::class, 'activateRecipeItem'])->name('recipe-items.activate');
    Route::post('recipe-items/{code}/deactivate', [RecipeController::class, 'deactivateRecipeItem'])->name('recipe-items.deactivate');
});
