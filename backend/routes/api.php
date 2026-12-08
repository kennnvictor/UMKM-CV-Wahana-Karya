<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SearchLogController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/analytics/search-logs', [SearchLogController::class, 'store'])->middleware('throttle:30,1');
