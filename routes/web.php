<?php

use App\Http\Controllers\AhpController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/discover', [PublicPortalController::class, 'discover'])->name('discover');
Route::get('/brands', [PublicPortalController::class, 'brands'])->name('brands.index');
Route::get('/products/{slug}', [PublicPortalController::class, 'productDetail'])->name('products.show');
Route::get('/find-my-match', [AhpController::class, 'index'])->name('find-my-match');
Route::get('/about', [PublicPortalController::class, 'about'])->name('about');

Route::prefix('ahp')->name('ahp.')->group(function () {
    Route::get('/', [AhpController::class, 'index'])->name('index');
    Route::post('/calculate', [AhpController::class, 'calculate'])->name('calculate');
    Route::get('/summary', [AhpController::class, 'summary'])->name('summary');
    Route::post('/reset', [AhpController::class, 'reset'])->name('reset');
});

Route::prefix('saw')->name('saw.')->group(function () {
    Route::post('/calculate', [RecommendationController::class, 'calculate'])->name('calculate');
    Route::get('/results', [RecommendationController::class, 'results'])->name('results');
});
