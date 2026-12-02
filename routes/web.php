<?php

use App\Http\Controllers\PublicPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/discover', [PublicPortalController::class, 'discover'])->name('discover');
Route::get('/brands', [PublicPortalController::class, 'brands'])->name('brands.index');
Route::get('/products/{slug}', [PublicPortalController::class, 'productDetail'])->name('products.show');
Route::get('/find-my-match', [PublicPortalController::class, 'findMyMatchPreview'])->name('find-my-match');
Route::get('/about', [PublicPortalController::class, 'about'])->name('about');
