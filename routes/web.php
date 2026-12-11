<?php

use App\Http\Controllers\IngredientController;
use App\Http\Controllers\LoginController;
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
    Route::delete('ingredients/{code}', [IngredientController::class, 'deleteIngredient'])->name('ingredients.destroy');
    Route::post('ingredients/{code}/activate', [IngredientController::class, 'activateIngredient'])->name('ingredients.activate');
    Route::post('ingredients/{code}/deactivate', [IngredientController::class, 'deactivateIngredient'])->name('ingredients.deactivate');
});