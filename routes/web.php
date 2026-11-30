<?php

use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\RecipeRatingController;
use App\Livewire\Recipes\Create as CreateRecipe;
use App\Livewire\Recipes\Edit as EditRecipe;
use Illuminate\Support\Facades\Route;

Route::get('/', [RecipeController::class, 'index'])->name('home');

Route::livewire('recettes/ajouter', CreateRecipe::class)
    ->middleware('auth')
    ->name('recipes.create');

Route::post('recettes/importer', [RecipeImportController::class, 'store'])
    ->middleware('auth')
    ->name('recipes.import');

Route::livewire('recettes/{recipe}/modifier', EditRecipe::class)
    ->middleware('auth')
    ->name('recipes.edit');

Route::get('recettes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');

Route::delete('recettes/{recipe}', [RecipeController::class, 'destroy'])
    ->middleware('auth')
    ->name('recipes.destroy');

Route::post('recettes/{recipe}/note', [RecipeRatingController::class, 'store'])
    ->middleware('auth')
    ->name('recipes.rate');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
